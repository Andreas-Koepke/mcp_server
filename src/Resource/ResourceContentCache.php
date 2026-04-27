<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resource;

use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\Context\CacheContextsManager;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;

/**
 * Wraps resource content generation with a variation-cache layer.
 *
 * Both the resource-provider and resource-template-provider registration
 * closures delegate to this service so the access-check, cache-lookup,
 * cache-store flow lives in one place.
 *
 * Cache key strategy (mirrors Drupal render caching):
 * 1. Look up a variation-pointer stored at "mcp_resource:{uri}".
 * 2. If present, reconstruct "mcp_resource:{uri}:{context_suffix}" and
 *    fetch the real entry.
 * 3. On miss: invoke the content callback, merge access metadata, derive
 *    the context suffix, store both pointer and content entry, return.
 *
 * Plugins opt out of caching by returning a DTO whose CacheableMetadata
 * has max-age 0; in that case no cache reads or writes occur for content
 * (access is always re-evaluated regardless).
 */
final class ResourceContentCache {

  /**
   * Constructs a ResourceContentCache.
   *
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   The default cache backend.
   * @param \Drupal\Core\Cache\Context\CacheContextsManager $cacheContextsManager
   *   The cache contexts manager for resolving context tokens to keys.
   */
  public function __construct(
    private readonly CacheBackendInterface $cache,
    private readonly CacheContextsManager $cacheContextsManager,
  ) {}

  /**
   * Generates or returns cached resource content.
   *
   * Access is evaluated on every call and its cacheability metadata is
   * merged into the stored cache entry. Content generation is short-
   * circuited on cache hit.
   *
   * @param string $expandedUri
   *   The fully-expanded resource URI used as the cache key base.
   * @param callable $accessCallback
   *   Returns an \Drupal\Core\Access\AccessResultInterface. Invoked before
   *   any cache lookup; result is never cached.
   * @param callable $contentCallback
   *   Returns ?CacheableResourceContent. Invoked only on cache miss.
   *
   * @return array
   *   The ResourceContents payload array (uri, mimeType, text or blob).
   *
   * @throws \Drupal\mcp_server\Exception\McpAuthorizationDeniedException
   *   When $accessCallback returns a non-allowed result.
   * @throws \RuntimeException
   *   When $contentCallback returns NULL (resource not found).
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
      throw new McpAuthorizationDeniedException(
        sprintf('Access denied for resource "%s".', $expandedUri),
      );
    }

    $baseKey = 'mcp_resource:' . $expandedUri;

    // Check for a variation pointer stored at the base key.
    $pointer = $this->cache->get($baseKey);
    if ($pointer !== FALSE && is_string($pointer->data)) {
      $contextKey = $baseKey . ':' . $pointer->data;
      $entry = $this->cache->get($contextKey);
      if ($entry !== FALSE) {
        return $entry->data;
      }
    }

    // Cache miss — generate content.
    $dto = $contentCallback();
    if ($dto === NULL) {
      throw new \RuntimeException(
        sprintf('Resource not found: %s', $expandedUri),
      );
    }

    // Merge access result cacheability into the DTO metadata.
    $dto = $dto->addCacheableDependency($access);

    $metadata = $dto->metadata;
    $maxAge = $metadata->getCacheMaxAge();

    // Build the context-suffix for the keyed cache entry.
    $contexts = $metadata->getCacheContexts();
    $contextSuffix = implode(
      ':',
      $this->cacheContextsManager->convertTokensToKeys($contexts)->getKeys(),
    );

    // Store only when max-age is non-zero.
    if ($maxAge !== 0) {
      $contextKey = $baseKey . ':' . $contextSuffix;
      $expire = $maxAge === CacheBackendInterface::CACHE_PERMANENT
        ? CacheBackendInterface::CACHE_PERMANENT
        : time() + $maxAge;
      $this->cache->set(
        $contextKey,
        $dto->toResourceContents(),
        $expire,
        $metadata->getCacheTags(),
      );
      // Store the variation pointer so future requests resolve the key.
      $this->cache->set($baseKey, $contextSuffix, $expire);
    }

    return $dto->toResourceContents();
  }

}
