<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\Service;

use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Discovers and aggregates OAuth scopes from MCP tool configurations.
 *
 * This service provides metadata discovery for OAuth scopes supported by the
 * MCP server based on enabled tool configurations. Scopes are aggregated and
 * deduplicated from each config entity's third-party settings under the
 * `mcp_server_oauth` namespace (key `scopes`).
 */
final class OAuthScopeDiscoveryService {

  /**
   * Constructs a new OAuthScopeDiscoveryService.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager for loading MCP tool configurations and scopes.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Gets all unique OAuth scopes supported by enabled MCP tools.
   *
   * Loads all enabled `mcp_tool_config` entities, reads scope names from each
   * entity's `mcp_server_oauth.scopes` third-party setting, then deduplicates
   * and sorts the result alphabetically.
   *
   * @return array
   *   Array of unique scope IDs (strings), sorted alphabetically.
   *   Empty array if no scopes are configured.
   */
  public function getScopesSupported(): array {
    try {
      $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    }
    catch (InvalidPluginDefinitionException | PluginNotFoundException $e) {
      return [];
    }

    $configs = array_filter(
      $storage->loadMultiple(),
      static fn ($config): bool => $config instanceof ConfigEntityInterface
        && $config->status(),
    );

    // Aggregate scopes from `mcp_server_oauth.scopes` third-party settings.
    // The `mcp_server_oauth` submodule owns this namespace, so config entities
    // stay decoupled from OAuth specifics.
    $all_scope_names = array_reduce(
      $configs,
      static function (array $scopes, ConfigEntityInterface $config): array {
        $config_scopes = $config->getThirdPartySetting('mcp_server_oauth', 'scopes', []);
        return array_merge($scopes, is_array($config_scopes) ? $config_scopes : []);
      },
      []
    );

    $scope_names = array_values(array_unique($all_scope_names));
    sort($scope_names);

    return $scope_names;
  }

}
