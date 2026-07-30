<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Config\Entity\ConfigEntityStorage;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\EntityMalformedException;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Access\McpServerAccessControlHandler;
use Drupal\mcp_server\Form\McpServerForm;
use Drupal\mcp_server\McpServerListBuilder;

/**
 * Defines the MCP Server configuration entity.
 *
 * Each entity is an independently addressable MCP endpoint answering at
 * {base_path}/{path}, resolved by McpServerPathConverter without any route
 * rebuilds. Which server answers at the base path itself is a site-wide
 * choice stored in the mcp_server.settings "default_server" key (edited on
 * the module's Settings tab); while a server is the default its path lies
 * dormant and only the base path serves it.
 *
 * preSave() (skipped during config sync) requires every server to define a
 * path that is valid and unique across all servers.
 */
#[ConfigEntityType(
  id: 'mcp_server',
  label: new TranslatableMarkup('MCP Server'),
  label_collection: new TranslatableMarkup('MCP Servers'),
  label_singular: new TranslatableMarkup('MCP server'),
  label_plural: new TranslatableMarkup('MCP servers'),
  config_prefix: 'server',
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'status' => 'status',
  ],
  handlers: [
    'storage' => ConfigEntityStorage::class,
    'list_builder' => McpServerListBuilder::class,
    'access' => McpServerAccessControlHandler::class,
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
    'form' => [
      'add' => McpServerForm::class,
      'edit' => McpServerForm::class,
      'delete' => EntityDeleteForm::class,
    ],
  ],
  links: [
    'collection' => '/admin/config/services/mcp-server',
    'add-form' => '/admin/config/services/mcp-server/add',
    'edit-form' => '/admin/config/services/mcp-server/{mcp_server}',
    'delete-form' => '/admin/config/services/mcp-server/{mcp_server}/delete',
    'enable' => '/admin/config/services/mcp-server/{mcp_server}/enable',
    'disable' => '/admin/config/services/mcp-server/{mcp_server}/disable',
  ],
  admin_permission: 'administer mcp server',
  label_count: [
    'singular' => '@count MCP server',
    'plural' => '@count MCP servers',
  ],
  config_export: [
    'id',
    'label',
    'path',
    'server_version',
    'server_instructions',
    'pagination_limit',
    'tools',
    'status',
  ],
)]
final class McpServer extends ConfigEntityBase {

  /**
   * The endpoint sub-path under the MCP base path.
   *
   * Required and unique across servers. Dormant while this server is the
   * site's default server, which answers at the base path instead.
   */
  protected ?string $path = NULL;

  /**
   * The version reported in the MCP initialize handshake.
   */
  protected string $server_version = '1.0.0';

  /**
   * Optional instructions returned to clients at the initialize handshake.
   */
  protected ?string $server_instructions = NULL;

  /**
   * Maximum number of items returned in paginated responses.
   */
  protected int $pagination_limit = 50;

  /**
   * Tool plugins exposed by this server.
   *
   * A server exposes exactly the tools listed here — there is no implicit
   * registration of discovered plugins. Each row holds the tool plugin ID
   * and the per-server plugin configuration. The id key is only optional
   * to reflect that hand-edited config may omit it; such rows are ignored.
   *
   * @var array<int, array{id?: string, configuration?: array<string, mixed>}>
   */
  protected array $tools = [];

  /**
   * Gets the endpoint sub-path.
   */
  public function getPath(): ?string {
    return $this->path;
  }

  /**
   * Sets the endpoint sub-path.
   */
  public function setPath(?string $path): static {
    $this->path = $path;
    return $this;
  }

  /**
   * The permission granting use of this server's endpoint.
   *
   * Generated per server by McpServerPermissions and checked by the access
   * control handler's 'use' operation.
   */
  public function accessPermission(): string {
    return sprintf('access %s mcp server', $this->id());
  }

  /**
   * Whether this server is the site default answering at the base path.
   */
  public function isDefaultServer(): bool {
    return \Drupal::config('mcp_server.settings')
      ->get('default_server') === $this->id();
  }

  /**
   * Gets the version reported in the initialize handshake.
   */
  public function getServerVersion(): string {
    return $this->server_version;
  }

  /**
   * Gets the initialize-handshake instructions, if configured.
   */
  public function getServerInstructions(): ?string {
    return $this->server_instructions;
  }

  /**
   * Gets the pagination limit for list responses.
   */
  public function getPaginationLimit(): int {
    return $this->pagination_limit;
  }

  /**
   * Gets the tool rows exposed by this server.
   *
   * @return array<int, array{id?: string, configuration?: array<string, mixed>}>
   *   The tool rows, each holding a plugin ID and its configuration.
   */
  public function getTools(): array {
    return $this->tools;
  }

  /**
   * Whether the given tool plugin has been added to this server.
   */
  public function hasTool(string $plugin_id): bool {
    return $this->getToolConfiguration($plugin_id) !== NULL;
  }

  /**
   * Gets the stored configuration for an added tool plugin.
   *
   * @return array<string, mixed>|null
   *   The configuration, or NULL when the tool is not on this server.
   */
  public function getToolConfiguration(string $plugin_id): ?array {
    foreach ($this->tools as $tool) {
      if (($tool['id'] ?? NULL) === $plugin_id) {
        return $tool['configuration'] ?? [];
      }
    }
    return NULL;
  }

  /**
   * Adds a tool plugin to this server, or replaces its configuration.
   *
   * @param string $plugin_id
   *   The tool plugin ID.
   * @param array<string, mixed> $configuration
   *   The per-server plugin configuration. Tools are enabled unless the
   *   configuration says otherwise.
   */
  public function addTool(string $plugin_id, array $configuration = []): static {
    $configuration += ['enabled' => TRUE];
    $this->removeTool($plugin_id);
    $this->tools[] = ['id' => $plugin_id, 'configuration' => $configuration];
    return $this;
  }

  /**
   * Removes a tool plugin from this server.
   */
  public function removeTool(string $plugin_id): static {
    $this->tools = array_values(array_filter(
      $this->tools,
      static fn(array $tool) => ($tool['id'] ?? NULL) !== $plugin_id,
    ));
    return $this;
  }

  /**
   * Loads the enabled default server, if one exists.
   *
   * The default is the entity named by the mcp_server.settings
   * "default_server" key. A missing or disabled entity yields NULL: the
   * base path is deliberately unclaimed.
   */
  public static function loadDefault(): ?self {
    $id = \Drupal::config('mcp_server.settings')->get('default_server');
    if (!is_string($id) || $id === '') {
      return NULL;
    }
    $server = self::load($id);
    return $server instanceof self && $server->status() ? $server : NULL;
  }

  /**
   * Loads the enabled server answering at the given sub-path, if any.
   *
   * The default server never matches: while a server is the default its
   * path is dormant and only the base path serves it.
   */
  public static function loadByPath(string $path): ?self {
    $default_id = \Drupal::config('mcp_server.settings')->get('default_server');
    $servers = \Drupal::entityTypeManager()
      ->getStorage('mcp_server')
      ->loadByProperties(['path' => $path, 'status' => TRUE]);
    // Duplicate paths can only come from hand-edited config imports;
    // degrade deterministically rather than failing the request.
    ksort($servers);
    foreach ($servers as $server) {
      if ($server instanceof self && $server->id() !== $default_id) {
        return $server;
      }
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);

    // Trust imported config wholesale; enforcing invariants during sync
    // would abort the import midway.
    if ($this->isSyncing()) {
      return;
    }

    $path = trim((string) $this->path, "/ \t");
    if ($path === '') {
      throw new EntityMalformedException(sprintf(
        'MCP server "%s" must define a path.',
        $this->id(),
      ));
    }
    if (!preg_match('/^[a-z0-9_-]+$/', $path)) {
      throw new EntityMalformedException(sprintf(
        'MCP server "%s" path "%s" must contain only lowercase letters, numbers, underscores, and hyphens.',
        $this->id(),
        $path,
      ));
    }
    foreach ($storage->loadMultiple() as $server) {
      if ($server instanceof self
        && $server->id() !== $this->id()
        && $server->getPath() === $path
      ) {
        throw new EntityMalformedException(sprintf(
          'MCP server "%s" path "%s" is already used by server "%s".',
          $this->id(),
          $path,
          $server->id(),
        ));
      }
    }
    $this->path = $path;
  }

}
