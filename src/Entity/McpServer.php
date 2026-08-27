<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Config\Entity\ConfigEntityStorage;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\ToolPluginManager;

/**
 * Defines an MCP server: a named tool set served at its own endpoint.
 *
 * A server is a profile, not an access boundary. Every enabled server answers
 * at its own path, and the server resolver chain picks which one answers at
 * the base path. Tool-level access stays with the tool plugins.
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
  protected string $server_version = '1.0.0';

  /**
   * Optional guidance returned to clients at the initialize handshake.
   */
  protected ?string $server_instructions = NULL;

  /**
   * Maximum number of items returned in paginated responses.
   */
  protected int $pagination_limit = 50;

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
    return $this->server_version;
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
    return $this->pagination_limit;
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
  public function calculateDependencies(): static {
    parent::calculateDependencies();

    foreach ($this->toolProviders() as $provider) {
      $this->addDependency('module', $provider);
    }

    return $this;
  }

  /**
   * {@inheritdoc}
   *
   * Drops tools whose providing module is being uninstalled so the server
   * survives instead of being deleted along with the module.
   */
  public function onDependencyRemoval(array $dependencies): bool {
    $changed = parent::onDependencyRemoval($dependencies);
    if ($this->tools === NULL) {
      return $changed;
    }

    $removed_modules = $dependencies['module'] ?? [];
    $providers = $this->toolProviders();
    $remaining = array_values(array_filter(
      $this->tools,
      static fn(string $plugin_id): bool => !in_array($providers[$plugin_id] ?? NULL, $removed_modules, TRUE),
    ));

    if ($remaining !== $this->tools) {
      $this->tools = $remaining;
      return TRUE;
    }

    return $changed;
  }

  /**
   * Maps each listed tool plugin ID to the module providing it.
   *
   * Plugin IDs with no discovered definition are skipped; the factory logs
   * those at build time.
   *
   * @return array<string, string>
   *   Providing module names keyed by tool plugin ID.
   */
  private function toolProviders(): array {
    if ($this->tools === NULL) {
      return [];
    }

    $manager = $this->toolPluginManager();
    $providers = [];
    foreach ($this->tools as $plugin_id) {
      $definition = $manager->getDefinition($plugin_id, FALSE);
      $provider = $definition?->getProvider();
      if (is_string($provider) && $provider !== '') {
        $providers[$plugin_id] = $provider;
      }
    }

    return $providers;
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
