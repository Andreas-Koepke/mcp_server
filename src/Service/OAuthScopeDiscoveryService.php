<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Service;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Discovers and aggregates OAuth scopes from MCP tool configurations.
 *
 * This service provides metadata discovery for OAuth scopes supported by the
 * MCP server based on enabled tool configurations. Scopes are aggregated,
 * deduplicated, and cached for performance.
 */
final class OAuthScopeDiscoveryService {

  /**
   * Cache ID for storing aggregated scopes.
   */
  private const CACHE_ID = 'mcp_server:scopes_supported';

  /**
   * Cache tag for invalidating scope discovery cache.
   */
  private const CACHE_TAG = 'mcp_server:discovery';

  /**
   * Constructs a new OAuthScopeDiscoveryService.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager for loading MCP tool configurations and scopes.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cacheBackend
   *   The cache backend for storing aggregated scopes.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly CacheBackendInterface $cacheBackend,
  ) {}

  /**
   * Gets all unique OAuth scopes supported by enabled MCP tools.
   *
   * This method:
   * - Loads all enabled McpToolConfig entities
   * - Extracts scopes from each configuration
   * - Deduplicates and sorts scopes alphabetically
   * - Caches the result with 'mcp_server:discovery' tag.
   *
   * @return array
   *   Array of unique scope IDs (strings), sorted alphabetically.
   *   Empty array if no scopes are configured.
   */
  public function getScopesSupported(): array {
    // Check cache first.
    $cache = $this->cacheBackend->get(self::CACHE_ID);
    if ($cache !== FALSE) {
      return $cache->data;
    }

    // Load all enabled MCP tool configurations.
    $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    $config_ids = $storage->getQuery()
      ->condition('status', TRUE)
      ->accessCheck(FALSE)
      ->execute();

    if (empty($config_ids)) {
      // Cache empty result.
      $this->cacheBackend->set(
        self::CACHE_ID,
        [],
        Cache::PERMANENT,
        [self::CACHE_TAG]
      );
      return [];
    }

    // Load all enabled configurations.
    $configs = $storage->loadMultiple($config_ids);

    // Aggregate all scope IDs from configurations.
    $all_scope_ids = array_reduce(
      $configs,
      static fn(array $scopes, $config) => array_merge(
        $scopes,
        $config->getScopes()
      ),
      []
    );

    // Deduplicate scope IDs.
    $unique_scope_ids = array_unique($all_scope_ids);

    // Load scope entities directly using entity storage and extract names.
    $scope_names = [];
    try {
      $scope_storage = $this->entityTypeManager->getStorage('oauth2_scope');
      foreach ($unique_scope_ids as $scope_id) {
        try {
          $scope = $scope_storage->load($scope_id);
          if ($scope !== NULL) {
            $scope_names[] = $scope->getName();
          }
        }
        catch (\Exception $e) {
          // Skip scopes that fail to load.
          continue;
        }
      }
    }
    catch (\Exception $e) {
      // If scope storage fails, return empty array.
      $scope_names = [];
    }

    // Sort alphabetically and re-index for JSON array encoding.
    sort($scope_names);
    $scope_names = array_values(array_unique($scope_names));

    // Cache the result.
    $this->cacheBackend->set(
      self::CACHE_ID,
      $scope_names,
      Cache::PERMANENT,
      [self::CACHE_TAG]
    );

    return $scope_names;
  }

}
