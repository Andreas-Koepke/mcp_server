<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Config\Entity\ConfigEntityStorage;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server\Session\SessionStoreFactory;

/**
 * Defines an MCP server: a named tool set served at its own endpoint.
 *
 * A server is a profile, not an access boundary. Every enabled server answers
 * at its own path, and the server resolver chain picks which one answers at
 * the base path. Tool-level access stays with the tool plugins.
 *
 * @ConfigEntityType(
 *   id = "mcp_server",
 *   label = @Translation("MCP server"),
 *   label_collection = @Translation("MCP servers"),
 *   label_singular = @Translation("MCP server"),
 *   label_plural = @Translation("MCP servers"),
 *   label_count = @PluralTranslation(
 *     singular = "@count MCP server",
 *     plural = "@count MCP servers",
 *   ),
 *   config_prefix = "server",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "status" = "status",
 *   },
 *   handlers = {
 *     "storage" = "Drupal\Core\Config\Entity\ConfigEntityStorage",
 *     "form" = {
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm",
 *     },
 *   },
 *   admin_permission = "administer mcp server",
 *   config_export = {
 *     "id",
 *     "label",
 *     "server_version",
 *     "server_instructions",
 *     "pagination_limit",
 *     "tools",
 *     "status",
 *   },
 * )
 */
#[ConfigEntityType(
  id: 'mcp_server',
  label: new TranslatableMarkup('MCP server'),
  label_collection: new TranslatableMarkup('MCP servers'),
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
    'form' => [
      'delete' => EntityDeleteForm::class,
    ],
  ],
  admin_permission: 'administer mcp server',
  label_count: [
    'singular' => '@count MCP server',
    'plural' => '@count MCP servers',
  ],
  config_export: [
    'id',
    'label',
    'server_version',
    'server_instructions',
    'pagination_limit',
    'tools',
    'status',
  ],
)]
final class McpServer extends ConfigEntityBase {

  /**
   * The version reported in the MCP initialize handshake.
   */
  protected ?string $server_version = '1.0.0';

  /**
   * Optional guidance returned to clients at the initialize handshake.
   */
  protected ?string $server_instructions = NULL;

  /**
   * Maximum number of items returned in paginated responses.
   */
  protected ?int $pagination_limit = 50;

  /**
   * Tool plugin IDs this server exposes.
   *
   * NULL exposes every enabled tool plugin, which is what a fresh install
   * ships so the default endpoint works without configuration. A list, even
   * an empty one, is an allowlist.
   *
   * @var list<string>|null
   */
  protected ?array $tools = NULL;

  /**
   * Gets the version reported in the initialize handshake.
   */
  public function getServerVersion(): string {
    return $this->server_version ?? throw new \LogicException('The MCP server version is missing.');
  }

  /**
   * Gets the instructions returned at the initialize handshake.
   */
  public function getServerInstructions(): ?string {
    return $this->server_instructions;
  }

  /**
   * Gets the maximum number of items per paginated response.
   */
  public function getPaginationLimit(): int {
    return $this->pagination_limit ?? throw new \LogicException('The MCP server pagination limit is missing.');
  }

  /**
   * Gets the tool plugin IDs this server exposes.
   *
   * @return list<string>|null
   *   The allowlist, or NULL when every enabled tool plugin is exposed.
   */
  public function getTools(): ?array {
    return $this->tools;
  }

  /**
   * Whether this server exposes every enabled tool plugin.
   */
  public function exposesAllTools(): bool {
    return $this->tools === NULL;
  }

  /**
   * Whether this server exposes the given tool plugin.
   */
  public function exposesTool(string $plugin_id): bool {
    return $this->tools === NULL || in_array($plugin_id, $this->tools, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);
    // Normalize the allowlist so exports are order- and
    // duplicate-insensitive — but never during import, where the sync
    // directory is canonical and re-sorting would leave active config
    // permanently diverged from it. Same guard as Role::preSave().
    if (!$this->isSyncing() && $this->tools !== NULL) {
      $tools = array_values(array_unique($this->tools));
      sort($tools);
      $this->tools = $tools;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(EntityStorageInterface $storage, $update = TRUE): void {
    parent::postSave($storage, $update);
    // A rename orphans the old session collection; delete it so a later
    // server reusing the old machine name cannot resume its sessions. The
    // default-server pointer follows the rename, keeping the base path
    // answering and the settings ConfigExists constraint satisfied.
    $original_id = $this->getOriginalId();
    if (!$update || $original_id === NULL || $original_id === $this->id()) {
      return;
    }
    static::deleteSessionCollection($original_id);
    // Not during import: the sync directory is canonical for
    // mcp_server.settings, and writing it here would leave active config
    // diverged from it.
    if ($this->isSyncing()) {
      return;
    }
    $settings = \Drupal::configFactory()->getEditable('mcp_server.settings');
    if ($settings->get('default_server') === $original_id) {
      $settings->set('default_server', $this->id())->save();
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function postDelete(EntityStorageInterface $storage, array $entities): void {
    parent::postDelete($storage, $entities);
    $settings = \Drupal::configFactory()->getEditable('mcp_server.settings');
    foreach ($entities as $entity) {
      // Sessions are the isolation guarantee of the per-server collections:
      // without this, a later server with the same machine name resumes the
      // deleted server's sessions against a different tool set. Sessions are
      // runtime state, so this runs during a config import too.
      static::deleteSessionCollection((string) $entity->id());
      // Keep the default-server pointer coherent, like SearchPage does for
      // the default search page. Not during import: the sync directory is
      // canonical for mcp_server.settings, and writing it here would leave
      // active config diverged from it.
      if (!$entity->isSyncing() && $settings->get('default_server') === $entity->id()) {
        $settings->set('default_server', NULL)->save();
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies(): static {
    parent::calculateDependencies();

    foreach ($this->toolDependencies() as $type => $names) {
      foreach ($names as $name) {
        $this->addDependency($type, $name);
      }
    }

    return $this;
  }

  /**
   * {@inheritdoc}
   *
   * Drops tools that depend on what is being removed so the server survives
   * instead of being deleted along with its tools' dependencies.
   */
  public function onDependencyRemoval(array $dependencies): bool {
    $changed = parent::onDependencyRemoval($dependencies);
    if ($this->tools === NULL) {
      return $changed;
    }

    $removed_modules = $dependencies['module'] ?? [];
    $removed_config = [];
    foreach ($dependencies['config'] ?? [] as $config_entity) {
      $removed_config[] = $config_entity->getConfigDependencyName();
    }

    $manager = $this->toolPluginManager();
    $remaining = [];
    foreach ($this->tools as $plugin_id) {
      $definition = $manager->getDefinition($plugin_id, FALSE);
      if ($definition === NULL) {
        // An unresolvable entry cannot be attributed to what is being
        // removed, but keeping it would return FALSE below and let
        // ConfigManager delete the whole server. Failing safe prunes it —
        // at the cost that a tool whose module was only temporarily
        // uninstalled loses its allowlist entry when an unrelated
        // dependency is removed later, so log what was dropped.
        \Drupal::logger('mcp_server')->warning(
          'Pruned unresolvable tool "@id" from MCP server "@server" during dependency removal.',
          ['@id' => $plugin_id, '@server' => $this->id()],
        );
        continue;
      }
      $definition_dependencies = $definition instanceof ToolDefinition
        ? $definition->getConfigDependencies()
        : [];
      $modules = $definition_dependencies['module'] ?? [];
      $provider = $definition->getProvider();
      if (is_string($provider) && $provider !== '') {
        $modules[] = $provider;
      }
      if (array_intersect($modules, $removed_modules) !== []) {
        continue;
      }
      if (array_intersect($definition_dependencies['config'] ?? [], $removed_config) !== []) {
        continue;
      }
      $remaining[] = $plugin_id;
    }

    if ($remaining !== $this->tools) {
      $this->tools = $remaining;
      return TRUE;
    }

    return $changed;
  }

  /**
   * Collects the dependencies of every listed tool, keyed by dependency type.
   *
   * Merges each tool's providing module with the dependencies its definition
   * declares (ToolDefinition::getConfigDependencies()) — the shape core's
   * PluginDependencyTrait reads from DependentPluginDefinitionInterface
   * definitions, an interface ToolDefinition intentionally does not
   * implement. Plugin IDs with no discovered definition are skipped; the
   * factory logs those at build time.
   *
   * @return array<string, list<string>>
   *   Dependency names keyed by type ('module', 'config'). A new type here
   *   needs a matching prune branch in onDependencyRemoval().
   */
  private function toolDependencies(): array {
    if ($this->tools === NULL) {
      return [];
    }

    $manager = $this->toolPluginManager();
    $dependencies = [];
    foreach ($this->tools as $plugin_id) {
      $definition = $manager->getDefinition($plugin_id, FALSE);
      if ($definition === NULL) {
        continue;
      }
      $provider = $definition->getProvider();
      if (is_string($provider) && $provider !== '') {
        $dependencies['module'][] = $provider;
      }
      if ($definition instanceof ToolDefinition) {
        foreach ($definition->getConfigDependencies() as $type => $names) {
          foreach ($names as $name) {
            $dependencies[$type][] = $name;
          }
        }
      }
    }

    return array_map(static fn(array $names): array => array_values(array_unique($names)), $dependencies);
  }

  /**
   * Deletes the session collection backing a server ID.
   *
   * @param string $id
   *   The server machine name whose sessions to delete.
   */
  private static function deleteSessionCollection(string $id): void {
    // SharedTempStoreFactory namespaces its collections with
    // 'tempstore.shared.'; see SessionStoreFactory for the per-server name.
    \Drupal::service('keyvalue.expirable')
      ->get('tempstore.shared.' . SessionStoreFactory::COLLECTION_PREFIX . $id)
      ->deleteAll();
  }

  /**
   * Gets the tool plugin manager.
   *
   * Entities cannot receive constructor injection, so this mirrors the
   * service lookup McpPromptConfig uses for its completion providers.
   */
  private function toolPluginManager(): ToolPluginManager {
    return \Drupal::service('plugin.manager.mcp_server.tool');
  }

}
