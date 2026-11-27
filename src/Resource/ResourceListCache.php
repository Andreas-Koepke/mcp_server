<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resource;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\VariationCacheInterface;
use Drupal\mcp_server\Plugin\ResourceProviderInterface;

/**
 * Caches the resource list of each resource provider plugin.
 *
 * The server is built for every request, and the build registers every
 * listed resource, so without this cache a tools/call would run each
 * provider's getResources(). The list is stored in core's variation cache
 * under the plugin ID and configuration, with the plugin's own cache
 * contexts, tags and max-age. Only the list is cached here; resource
 * content goes through ResourceContentCache.
 */
final class ResourceListCache {

  /**
   * Constructs a ResourceListCache.
   *
   * @param \Drupal\Core\Cache\VariationCacheInterface $variationCache
   *   The variation cache resource lists are stored in.
   */
  public function __construct(
    private readonly VariationCacheInterface $variationCache,
  ) {}

  /**
   * Returns the provider's resource list, building it on a cache miss.
   *
   * @param \Drupal\mcp_server\Plugin\ResourceProviderInterface $provider
   *   The resource provider plugin.
   *
   * @return array
   *   The entries getResources() returned when the list was cached.
   */
  public function get(ResourceProviderInterface $provider): array {
    $cacheability = CacheableMetadata::createFromObject($provider);
    if ($cacheability->getCacheMaxAge() === 0) {
      return $provider->getResources();
    }

    // The plugin knows its cacheability before it builds the list, so the
    // same metadata is the initial and the final one and no redirect is
    // stored.
    $keys = [
      'mcp_resource_list',
      $provider->getPluginId(),
      hash('sha256', serialize($provider->getConfiguration())),
    ];
    $cached = $this->variationCache->get($keys, $cacheability);
    if ($cached !== FALSE) {
      return $cached->data;
    }

    $resources = $provider->getResources();
    $this->variationCache->set($keys, $resources, $cacheability, $cacheability);
    return $resources;
  }

}
