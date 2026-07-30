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
 * Each entity is an independently addressable MCP endpoint. The default
 * server (is_default = TRUE) answers at the base path (/mcp by default);
 * every other server answers at {base_path}/{path}, resolved by
 * McpServerPathConverter without any route rebuilds.
 *
 * Invariants, enforced in preSave() (skipped during config sync):
 * - Exactly one entity has is_default = TRUE; marking a server default
 *   demotes the previous default.
 * - The default server has no path; non-default servers require a path
 *   that is unique across all servers.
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
    'is_default',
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
   * NULL for the default server, which owns the base path itself.
   */
  protected ?string $path = NULL;

  /**
   * Whether this server answers at the base path (/mcp).
   */
  protected bool $is_default = FALSE;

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
   * Gets the endpoint sub-path, or NULL for the default server.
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
   * Whether this server answers at the base path.
   */
  public function isDefaultServer(): bool {
    return $this->is_default;
  }

  /**
   * Marks this server as the default (base path) server.
   */
  public function setDefaultServer(bool $is_default): static {
    $this->is_default = $is_default;
    return $this;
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
   */
  public static function loadDefault(): ?self {
    $servers = \Drupal::entityTypeManager()
      ->getStorage('mcp_server')
      ->loadByProperties(['is_default' => TRUE, 'status' => TRUE]);
    // Duplicate defaults can only come from hand-edited config imports;
    // degrade deterministically rather than failing the request.
    ksort($servers);
    $server = reset($servers);
    return $server instanceof self ? $server : NULL;
  }

  /**
   * Loads the enabled server answering at the given sub-path, if any.
   */
  public static function loadByPath(string $path): ?self {
    $servers = \Drupal::entityTypeManager()
      ->getStorage('mcp_server')
      ->loadByProperties(['path' => $path, 'status' => TRUE]);
    ksort($servers);
    $server = reset($servers);
    return $server instanceof self ? $server : NULL;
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

    if ($this->is_default) {
      // The default server owns the base path; a sub-path is meaningless.
      $this->path = NULL;

      // Demote any other default so exactly one server claims the base
      // path. The demoted entity is no longer default when its own
      // preSave() runs, so this cannot recurse. A demoted default has no
      // path, which its own validation would reject — derive one from its
      // machine name so it stays reachable.
      foreach ($storage->loadMultiple() as $server) {
        if ($server instanceof self
          && $server->id() !== $this->id()
          && $server->isDefaultServer()
        ) {
          $server->setDefaultServer(FALSE);
          if ($server->getPath() === NULL) {
            $server->setPath(self::derivePath($server, $storage));
          }
          $server->save();
        }
      }
      return;
    }

    $path = trim((string) $this->path, "/ \t");
    if ($path === '') {
      throw new EntityMalformedException(sprintf(
        'MCP server "%s" is not the default server and must define a path.',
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

  /**
   * Derives a free endpoint path for a server from its machine name.
   */
  private static function derivePath(self $server, EntityStorageInterface $storage): string {
    $taken = [];
    foreach ($storage->loadMultiple() as $other) {
      if ($other instanceof self
        && $other->id() !== $server->id()
        && $other->getPath() !== NULL
      ) {
        $taken[$other->getPath()] = TRUE;
      }
    }

    $base = preg_replace('/[^a-z0-9_-]/', '_', (string) $server->id()) ?? 'server';
    $candidate = $base;
    $suffix = 0;
    while (isset($taken[$candidate])) {
      $candidate = $base . '_' . ++$suffix;
    }
    return $candidate;
  }

}
