<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resource;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\VariationCacheInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Session\AccountInterface;
use Mcp\Schema\Content\BlobResourceContents;
use Mcp\Schema\Content\TextResourceContents;
use Mcp\Schema\Enum\CacheScope;
use Mcp\Schema\Result\ReadResourceResult;
use Mcp\Server\Exception\ResourceNotFoundException;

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
 * their own context values. The same cacheability becomes the ttlMs and
 * cacheScope hints of the result, which tell clients how long and how
 * widely they may cache it.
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
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory, for the resource_max_ttl setting.
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The caller, which decides whether a shared cache may keep the result.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service, for how long a cache hit has left.
   */
  public function __construct(
    private readonly VariationCacheInterface $variationCache,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly AccountInterface $currentUser,
    private readonly TimeInterface $time,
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
   * @return \Mcp\Schema\Result\ReadResourceResult
   *   The contents with the ttlMs and cacheScope hints.
   *
   * @throws \Mcp\Server\Exception\ResourceNotFoundException
   *   When $accessCallback returns a non-allowed result, or $contentCallback
   *   returns NULL. Both cases throw the same exception so a denied read
   *   does not reveal that the resource exists.
   */
  public function generate(
    string $expandedUri,
    callable $accessCallback,
    callable $contentCallback,
  ): ReadResourceResult {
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
      assert($cached->data instanceof CacheableResourceContent);
      // A client copy must not outlive this entry, so a hit sends the time
      // the entry has left. This access result can also expire sooner.
      $expire = (int) $cached->expire;
      $time_left = (new CacheableMetadata())->setCacheMaxAge(
        $expire === Cache::PERMANENT ? Cache::PERMANENT : max(0, $expire - $this->time->getRequestTime()),
      );
      return $this->toReadResult($cached->data
        ->addCacheableDependency($access_cacheability)
        ->addCacheableDependency($time_left));
    }

    $dto = $contentCallback();
    if ($dto === NULL) {
      throw new ResourceNotFoundException($expandedUri);
    }

    // The access result's contexts are the initial cacheability, so the
    // stored variation must vary by them too.
    $dto = $dto->addCacheableDependency($access_cacheability);
    // The DTO keeps its metadata, which a hit needs for the hints.
    $this->variationCache->set($keys, $dto, $dto->metadata, $access_cacheability);
    return $this->toReadResult($dto);
  }

  /**
   * Builds the result, with hints derived from the content's cacheability.
   *
   * @param \Drupal\mcp_server\Resource\CacheableResourceContent $dto
   *   The content, with the access result's cacheability merged in.
   *
   * @return \Mcp\Schema\Result\ReadResourceResult
   *   The result the SDK sends as is.
   */
  private function toReadResult(CacheableResourceContent $dto): ReadResourceResult {
    // Clients can't see tag invalidations, so the setting bounds how stale
    // their copy can get, whatever the content's own max-age.
    $max_ttl = max(0, (int) $this->configFactory->get('mcp_server.settings')->get('resource_max_ttl'));
    $max_age = $dto->metadata->getCacheMaxAge();
    $ttl = $max_age === Cache::PERMANENT ? $max_ttl : min($max_age, $max_ttl);

    $content = $dto->toResourceContents();
    return new ReadResourceResult(
      [isset($content['text']) ? TextResourceContents::fromArray($content) : BlobResourceContents::fromArray($content)],
      $ttl * 1000,
      // A shared cache keys on the URI and never runs access checks, like a
      // reverse proxy, so core's rule for Cache-Control applies: public only
      // for an anonymous read of content that varies by nothing.
      $this->currentUser->isAnonymous() && $dto->metadata->getCacheContexts() === [] ? CacheScope::Public : CacheScope::Private,
    );
  }

}
