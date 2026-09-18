<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Drush\Commands;

use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountSwitcherInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\McpServerFactory;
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
 * Provides STDIO transport for MCP server, allowing AI assistants to interact
 * with Drupal via standard input/output streams.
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
  public function server(string $account): void {
    $user = $this->loadAccount($account);
    $this->accountSwitcher->switchTo($user);
    try {
      $this->logger()?->notice('Starting MCP server with STDIO transport as user {uid} ({account}).', [
        'uid' => $user->id(),
        'account' => $user->getAccountName(),
      ]);
      $this->serverFactory->create()->run($this->createTransport());
      $this->logger()?->info('MCP server stopped.');
    }
    catch (McpAuthorizationDeniedException $e) {
      // Match the HTTP path (McpExceptionSubscriber) and the exception's
      // documented contract: 401 maps to -32001, 403 maps to -32002.
      $error_code = $e->httpStatus === 401 ? -32001 : -32002;
      $this->logger()?->info(
        'Authorization denied (HTTP {status}): {reason}',
        [
          'status' => $e->httpStatus,
          'reason' => $e->getMessage(),
        ],
      );

      $error_response = json_encode([
        'jsonrpc' => '2.0',
        'error' => [
          'code' => $error_code,
          'message' => $e->getMessage(),
        ],
        'id' => NULL,
      ]);

      // Report the denial as JSON-RPC and end the session cleanly. The
      // request id is not recoverable at this level, so NULL is the JSON-RPC
      // fallback for an undetectable id. Rethrowing would only feed the MCP
      // client a Drush backtrace on top of the error frame. The is_resource
      // guard covers the degraded fopen-fallback path in createTransport(),
      // where the transport received the real STDOUT and the SDK closed it.
      if (is_resource(STDOUT)) {
        fwrite(STDOUT, $error_response . "\n");
      }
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
   * Server::run() closes the transport streams in its finally block, and
   * handing it the process-global STDIN/STDOUT constants leaves STDOUT closed
   * (the descriptor itself, beyond recovery via php://stdout) by the time the
   * authorization-denied handler writes to it. The php:// wrappers reference
   * duplicate file descriptors per the PHP manual, so the SDK closing them
   * leaves the constants usable.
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

}
