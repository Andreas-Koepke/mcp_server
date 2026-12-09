<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Cache;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * PSR-16 cache adapter backed by Drupal's cache.discovery bin.
 *
 * Used to cache MCP attribute discovery results across requests.
 * CachedDiscoverer only calls get(), set(), and clear(), so the
 * multi-item methods are not needed and throw on use.
 *
 * @internal
 */
readonly final class DrupalDiscoveryCache implements CacheInterface {

  public function __construct(
    private CacheBackendInterface $backend,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function get(string $key, mixed $default = NULL): mixed {
    $item = $this->backend->get($key);
    return ($item && isset($item->data)) ? $item->data : $default;
  }

  /**
   * {@inheritdoc}
   */
  public function set(string $key, mixed $value, \DateInterval|int|null $ttl = NULL): bool {
    $expire = ($ttl === NULL) ? Cache::PERMANENT : time() + (int) $ttl;
    $this->backend->set($key, $value, $expire);
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function delete(string $key): bool {
    $this->backend->delete($key);
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function clear(): bool {
    $this->backend->deleteAll();
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function has(string $key): bool {
    return (bool) $this->backend->get($key);
  }

  /**
   * {@inheritdoc}
   */
  public function getMultiple(iterable $keys, mixed $default = NULL): iterable {
    throw new \BadMethodCallException('Not implemented; not used by CachedDiscoverer.');
  }

  /**
   * {@inheritdoc}
   */
  public function setMultiple(iterable $values, \DateInterval|int|null $ttl = NULL): bool {
    throw new \BadMethodCallException('Not implemented; not used by CachedDiscoverer.');
  }

  /**
   * {@inheritdoc}
   */
  public function deleteMultiple(iterable $keys): bool {
    throw new \BadMethodCallException('Not implemented; not used by CachedDiscoverer.');
  }

}
