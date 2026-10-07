<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resource;

use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\VariationCacheInterface;
use Mcp\Exception\ResourceNotFoundException;

/**
 * Wraps resource content generation with a variation-cache layer.
 *
 * Both the resource-provider and resource-template-provider registration
 * closures delegate to this service so the access-check, cache-lookup,
 * cache-store flow lives in one place.
 *
 * Content is stored in core's variation cache under the resource URI, the
 * same store render caching uses. The access result is the initial
 * cacheability, and the content's cache contexts are resolved for the
 * current caller on every lookup, so each caller gets the variation for
 * their own context values.
 *
 * Plugins opt out of caching by returning a DTO whose CacheableMetadata
 * has max-age 0; in that case no cache reads or writes occur for content
 * (access is always re-evaluated regardless).
 *
 * @internal
 */
final class ResourceContentCache {

  /**
   * Constructs a ResourceContentCache.
   *
   * @param \Drupal\Core\Cache\VariationCacheInterface $variationCache
   *   The variation cache resource contents are stored in.
   */
  public function __construct(
    private readonly VariationCacheInterface $variationCache,
  ) {}

  /**
   * Generates or returns cached resource content.
   *
   * Access is evaluated on every call and its cacheability metadata is
   * merged into the stored cache entry. Content generation is short-
   * circuited on cache hit.
   *
   * @param string $expandedUri
   *   The fully-expanded resource URI used as the cache key.
   * @param callable $accessCallback
   *   Returns an \Drupal\Core\Access\AccessResultInterface. Invoked before
   *   any cache lookup; result is never cached.
   * @param callable $contentCallback
   *   Returns ?CacheableResourceContent. Invoked only on cache miss.
   *
   * @return array
   *   The ResourceContents payload array (uri, mimeType, text or blob).
   *
   * @throws \Mcp\Exception\ResourceNotFoundException
   *   When $accessCallback returns a non-allowed result, or $contentCallback
   *   returns NULL. Both cases throw the same exception so a denied read
   *   does not reveal that the resource exists.
   */
  public function generate(
    string $expandedUri,
    callable $accessCallback,
    callable $contentCallback,
  ): array {
    // Access check — never cached.
    $access = $accessCallback();
    assert($access instanceof AccessResultInterface);
    if (!$access->isAllowed()) {
      throw new ResourceNotFoundException($expandedUri);
    }

    // The URI is client-controlled and the variation cache joins keys and
    // context keys with ':', so hash it: no URI can spell another entry's ID.
    $keys = ['mcp_resource', hash('sha256', $expandedUri)];
    $access_cacheability = CacheableMetadata::createFromObject($access);
    $cached = $this->variationCache->get($keys, $access_cacheability);
    if ($cached !== FALSE) {
      return $cached->data;
    }

    $dto = $contentCallback();
    if ($dto === NULL) {
      throw new ResourceNotFoundException($expandedUri);
    }

    // The access result's contexts are the initial cacheability, so the
    // stored variation must vary by them too.
    $dto = $dto->addCacheableDependency($access_cacheability);
    $contents = $dto->toResourceContents();
    $this->variationCache->set($keys, $contents, $dto->metadata, $access_cacheability);
    return $contents;
  }

}
