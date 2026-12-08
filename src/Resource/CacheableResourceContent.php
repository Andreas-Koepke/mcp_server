<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resource;

use Drupal\Core\Cache\CacheableDependencyInterface;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Immutable value object that carries MCP resource content + cache metadata.
 *
 * Resource plugins return this DTO from getResourceContent() instead of a
 * plain array. The cache layer inspects $metadata to derive the cache key,
 * the TTL and the ttlMs and cacheScope hints a resources/read result gives
 * clients, and builds the result's contents from toResourceContents().
 *
 * Implicit default: CACHE_PERMANENT with no contexts or tags. To opt out of
 * caching, build the DTO with a CacheableMetadata whose max-age is 0:
 *   CacheableResourceContent::fromArray($content,
 *     (new CacheableMetadata())->setCacheMaxAge(0));
 *
 * The cache key is derived from the URI and the resolved cache contexts.
 */
final readonly class CacheableResourceContent {

  /**
   * Constructs a CacheableResourceContent.
   *
   * @param array $content
   *   The ResourceContents payload (uri, mimeType, text or blob).
   * @param \Drupal\Core\Cache\CacheableMetadata $metadata
   *   Cacheability metadata for this content.
   */
  public function __construct(
    public readonly array $content,
    public readonly CacheableMetadata $metadata,
  ) {}

  /**
   * Named constructor.
   *
   * @param array $content
   *   The ResourceContents payload.
   * @param \Drupal\Core\Cache\CacheableMetadata|null $metadata
   *   Optional metadata. Defaults to CACHE_PERMANENT with no
   *   contexts or tags.
   *
   * @return self
   *   New instance.
   */
  public static function fromArray(
    array $content,
    ?CacheableMetadata $metadata = NULL,
  ): self {
    return new self($content, $metadata ?? new CacheableMetadata());
  }

  /**
   * Returns the raw ResourceContents array the read result is built from.
   *
   * @return array
   *   Keys: uri, mimeType, and one of text or blob.
   */
  public function toResourceContents(): array {
    return $this->content;
  }

  /**
   * Returns a new instance with the dependency's cacheability merged in.
   *
   * @param \Drupal\Core\Cache\CacheableDependencyInterface $dependency
   *   The dependency whose cache metadata to merge.
   *
   * @return self
   *   New immutable instance.
   */
  public function addCacheableDependency(
    CacheableDependencyInterface $dependency,
  ): self {
    $merged = new CacheableMetadata();
    $merged->addCacheableDependency($this->metadata);
    $merged->addCacheableDependency($dependency);
    return new self($this->content, $merged);
  }

}
