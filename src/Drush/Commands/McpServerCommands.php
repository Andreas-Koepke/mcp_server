<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Drush\Commands;

use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Consolidation\OutputFormatters\StructuredData\RowsOfFields;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountSwitcherInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\McpServerFactory;
use Drupal\mcp_server\Resolver\ServerResolverInterface;
use Drupal\user\UserInterface;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
use Mcp\Server\Transport\StdioTransport;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Drush commands for MCP Server.
 *
 * Provides the STDIO transport for AI assistant clients and a listing of the
 * tools a server exposes.
 */
class McpServerCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Constructs a new McpServerCommands object.
   *
   * Drush instantiates command classes while discovering commands. Injecting
   * the built mcp_server.server would therefore construct a full Server on
   * every Drush invocation, instantiating every tool plugin, loading the
   * prompt config entities and running four plugin managers, and it can
   * resolve circularly when a tool plugin re-enters command discovery.
   * Injecting the factory defers the build to server().
   */
  public function __construct(
    #[Autowire(service: 'mcp_server.server.factory')]
    private readonly McpServerFactory $serverFactory,
    #[Autowire(service: 'account_switcher')]
    private readonly AccountSwitcherInterface $accountSwitcher,
    #[Autowire(service: 'mcp_server.server_resolver')]
    private readonly ServerResolverInterface $serverResolver,
    #[Autowire(service: 'entity_type.manager')]
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct();
  }

  /**
   * Start MCP server with STDIO transport.
   *
   * This command starts an MCP server that communicates via standard
   * input/output. It's designed to be used with AI assistant clients like
   * Claude Desktop.
   *
   * The session runs as the given account. This is executor attribution, not
   * client authentication: whoever can launch the process already has full
   * access to the site, so the argument only records which account
   * permission-gated tools evaluate against. The MCP client never chooses it.
   *
   * Example usage in MCP client configuration (e.g., Claude Desktop):
   * @code
   * {
   *   "mcpServers": {
   *     "drupal": {
   *       "command": "vendor/bin/drush",
   *       "args": ["mcp:server", "admin"]
   *     }
   *   }
   * }
   * @endcode
   */
  #[CLI\Command(name: 'mcp:server', aliases: ['mcps'])]
  #[CLI\Argument(name: 'account', description: 'User name or numeric ID to run the session as. An all-digit value is always read as an ID. 0 runs as anonymous.')]
  #[CLI\Usage(name: 'drush mcp:server admin', description: 'Start the MCP server with STDIO transport as the user named admin')]
  #[CLI\Usage(name: 'drush mcp:server 1', description: 'Start the MCP server with STDIO transport as user 1')]
  #[CLI\Usage(name: 'drush mcp:server admin --server=authoring', description: 'Serve a specific MCP server entity instead of the resolved default')]
  #[CLI\Option(name: 'server', description: 'Machine name of the MCP server entity to serve. Defaults to the server the resolver chain picks.')]
  public function server(string $account, array $options = ['server' => NULL]): void {
    $user = $this->loadAccount($account);
    $this->accountSwitcher->switchTo($user);
    try {
      // Resolve as the session account: a resolver may pick the server by
      // role.
      $server = $this->selectServer($options['server']);
      $this->logger()?->notice('Starting MCP server with STDIO transport as user {uid} ({account}).', [
        'uid' => $user->id(),
        'account' => $user->getAccountName(),
      ]);
      $this->serverFactory->create($server)->run($this->createTransport());
      $this->logger()?->info('MCP server stopped.');
    }
    catch (\Exception $e) {
      $this->logger()?->error('MCP server error: {message}', [
        'message' => $e->getMessage(),
      ]);
      throw $e;
    }
    finally {
      $this->accountSwitcher->switchBack();
    }
  }

  /**
   * Offers a user picker when the account argument is omitted in a terminal.
   *
   * The prompt is skipped when STDIN is not a TTY. An MCP client launches the
   * process with pipes on both ends, and anything written to STDOUT before
   * the handshake corrupts the transport. Symfony then rejects the missing
   * argument on STDERR before the server is built.
   */
  #[CLI\Hook(type: HookManager::INTERACT, target: 'mcp:server')]
  public function interactAccount(InputInterface $input): void {
    $account = $input->getArgument('account');
    // Compare explicitly: empty() treats "0", the anonymous session, as
    // missing and would open the picker over it.
    if (($account !== NULL && $account !== '') || !$this->stdinIsTerminal()) {
      return;
    }
    $uid = $this->io()->search(
      label: 'Run the MCP server as which user?',
      options: fn(string $query): array => $this->matchUsers($query),
      placeholder: 'Start typing a user name',
    );
    $input->setArgument('account', (string) $uid);
  }

  /**
   * Opens the STDIO transport over duplicates of the standard streams.
   *
   * Server::run() closes the transport streams in its finally block. Handing
   * it the process-global STDIN/STDOUT constants would close those
   * descriptors for the rest of the process, beyond recovery via
   * php://stdout. The php:// wrappers reference duplicate file descriptors
   * per the PHP manual, so the SDK closing them leaves the constants usable.
   */
  protected function createTransport(): StdioTransport {
    $stdin = fopen('php://stdin', 'r') ?: STDIN;
    $stdout = fopen('php://stdout', 'w') ?: STDOUT;
    return new StdioTransport($stdin, $stdout);
  }

  /**
   * Whether STDIN is attached to a terminal rather than a client pipe.
   */
  protected function stdinIsTerminal(): bool {
    return defined('STDIN') && stream_isatty(STDIN);
  }

  /**
   * Resolves the account argument to a user to run the session as.
   *
   * @throws \InvalidArgumentException
   *   When the value names no active user.
   */
  private function loadAccount(string $account): AccountInterface {
    $account = trim($account);
    if ($account === '0') {
      return new AnonymousUserSession();
    }

    $storage = $this->entityTypeManager->getStorage('user');
    if (ctype_digit($account)) {
      $user = $storage->load((int) $account);
    }
    else {
      $user = current($storage->loadByProperties(['name' => $account]));
    }

    if (!$user instanceof UserInterface) {
      throw new \InvalidArgumentException(sprintf('No user matches "%s".', $account));
    }
    if ($user->isBlocked()) {
      throw new \InvalidArgumentException(sprintf('User "%s" (%d) is blocked.', $user->getAccountName(), $user->id()));
    }
    return $user;
  }

  /**
   * Finds active users whose name contains the query, keyed by user ID.
   *
   * Runs before the account switch, so the query skips access checks: the
   * command is still anonymous at this point and the person at the terminal
   * already has full access to the site.
   *
   * @return array<int, string>
   *   User names keyed by user ID.
   */
  private function matchUsers(string $query): array {
    if ($query === '') {
      return [];
    }
    $storage = $this->entityTypeManager->getStorage('user');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('name', $query, 'CONTAINS')
      ->condition('status', 1)
      ->sort('name')
      ->range(0, 10)
      ->execute();

    $matches = [];
    foreach ($storage->loadMultiple($ids) as $user) {
      $matches[(int) $user->id()] = $user->getAccountName();
    }
    return $matches;
  }

  /**
   * Lists the tools a server exposes, after every registration gate.
   *
   * A server with `tools: null` exposes whatever is discovered and enabled,
   * so its config file never says what a client will see. This prints that
   * effective list from the same code path the server build uses. It is an
   * account-independent inventory: per-account tool access (checkAccess())
   * is enforced when a client connects, so a connecting account may see a
   * subset of this list.
   */
  #[CLI\Command(name: 'mcp:tools', aliases: ['mcpt'])]
  #[CLI\Usage(name: 'drush mcp:tools', description: 'List the tools the resolved default server exposes')]
  #[CLI\Usage(name: 'drush mcp:tools --server=authoring', description: 'List the tools a specific MCP server entity exposes')]
  #[CLI\Usage(name: 'drush mcp:tools --format=json', description: 'Print the list as JSON')]
  #[CLI\Option(name: 'server', description: 'Machine name of the MCP server entity to inspect. Defaults to the server the resolver chain picks.')]
  #[CLI\FieldLabels(labels: ['name' => 'Tool', 'plugin_id' => 'Plugin ID', 'provider' => 'Provider', 'title' => 'Title'])]
  #[CLI\DefaultTableFields(fields: ['name', 'plugin_id', 'provider', 'title'])]
  #[CLI\FilterDefaultField(field: 'name')]
  public function tools(array $options = ['server' => NULL, 'format' => 'table']): RowsOfFields {
    $server = $this->selectServer($options['server']);
    $rows = [];
    foreach ($this->serverFactory->exposedTools($server) as $name => $plugin) {
      $definition = $plugin->getPluginDefinition();
      $rows[] = [
        'name' => $name,
        'plugin_id' => $plugin->getPluginId(),
        'provider' => $definition instanceof ToolDefinition ? (string) $definition->getProvider() : '',
        'title' => (string) $plugin->getTitle(),
      ];
    }
    $this->logger()?->notice(
      'Server "{server}" exposes {count} tool(s).',
      ['server' => $server->id(), 'count' => count($rows)],
    );

    return new RowsOfFields($rows);
  }

  /**
   * Picks the server to serve: the named entity, or the resolver's choice.
   *
   * @throws \InvalidArgumentException
   *   When the named server does not exist or is disabled, or when nothing
   *   was named and the resolver chain has no enabled server.
   */
  private function selectServer(?string $server_id): McpServer {
    if ($server_id === NULL) {
      return $this->serverResolver->resolve()
        ?? throw new \InvalidArgumentException('No enabled MCP server resolved; pass --server=<id>.');
    }

    $server = $this->entityTypeManager->getStorage('mcp_server')->load($server_id);
    if (!$server instanceof McpServer || !$server->status()) {
      throw new \InvalidArgumentException(sprintf('MCP server "%s" does not exist or is disabled.', $server_id));
    }

    return $server;
  }

}
