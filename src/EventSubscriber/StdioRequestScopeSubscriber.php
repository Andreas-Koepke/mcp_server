<?php

declare(strict_types=1);

namespace Drupal\mcp_server\EventSubscriber;

use Drupal\Component\DependencyInjection\ContainerInterface;
use Drupal\Component\Plugin\Discovery\CachedDiscoveryInterface;
use Drupal\Core\Cache\CacheCollectorInterface;
use Drupal\Core\Cache\CacheTagsChecksumInterface;
use Drupal\Core\Cache\ChainedFastBackend;
use Drupal\Core\Cache\MemoryBackend;
use Drupal\Core\Config\CachedStorage;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Mcp\Event\RequestEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Gives every JSON-RPC request of a stdio session the memory of a new request.
 *
 * `drush mcp:server` is one PHP process for the whole client session, so
 * services that keep data in memory for one request would keep it for the
 * whole session, and writes from other processes would not show up.
 *
 * Services that keep other memory opt in with the mcp_server.request_scoped
 * tag and Symfony's ResetInterface.
 *
 * Over HTTP every message is a request of its own, so the PHP_SAPI check
 * leaves it alone.
 */
final class StdioRequestScopeSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a StdioRequestScopeSubscriber.
   *
   * @param \Drupal\Component\DependencyInjection\ContainerInterface $container
   *   The container whose instantiated services are reset.
   * @param list<string> $destructableServiceIds
   *   Services core destructs when a request ends.
   * @param list<string> $taggedServiceIds
   *   Services tagged mcp_server.request_scoped.
   */
  public function __construct(
    private readonly ContainerInterface $container,
    private readonly array $destructableServiceIds,
    private readonly array $taggedServiceIds,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [RequestEvent::class => ['onRequest', 999]];
  }

  /**
   * Ends the previous request and starts a new one.
   */
  public function onRequest(RequestEvent $event): void {
    if (PHP_SAPI !== 'cli') {
      return;
    }
    foreach ($this->initialized($this->destructableServiceIds) as $service) {
      $service->destruct();
    }
    foreach ($this->initialized($this->container->getServiceIds()) as $service) {
      self::reset($service);
    }
    foreach ($this->initialized($this->taggedServiceIds) as $service) {
      assert($service instanceof ResetInterface);
      $service->reset();
    }
    drupal_static_reset();
  }

  /**
   * Returns the already built services among the ids, once per object.
   *
   * @param list<string> $ids
   *   Service ids.
   *
   * @return array<int, object>
   *   The services, keyed by object id.
   */
  private function initialized(array $ids): array {
    $services = [];
    foreach (array_filter($ids, $this->container->initialized(...)) as $id) {
      $service = $this->container->get($id);
      $services[spl_object_id($service)] = $service;
    }
    return $services;
  }

  /**
   * Drops what a core service type keeps in memory for the current request.
   */
  private static function reset(object $service): void {
    if ($service instanceof CacheCollectorInterface
      || $service instanceof CacheTagsChecksumInterface
      || $service instanceof ChainedFastBackend
      || $service instanceof ConfigFactoryInterface) {
      $service->reset();
    }
    elseif ($service instanceof MemoryBackend) {
      $service->deleteAll();
    }
    elseif ($service instanceof CachedStorage) {
      $service->resetListCache();
    }
    elseif ($service instanceof CachedDiscoveryInterface && !$service instanceof EntityTypeManagerInterface) {
      self::reloadDefinitions($service);
    }
  }

  /**
   * Drops a plugin manager's in-memory definitions, keeping its cache entry.
   *
   * Plugin managers have no reset-only method. useCaches(FALSE) empties the
   * in-memory definitions (DefaultPluginManager::useCaches()), and
   * useCaches(TRUE) turns caching back on. The next getDefinitions() then
   * reads cache.discovery again, which a drush cr in another process rebuilt.
   * clearCachedDefinitions() is not used: it also invalidates that cache
   * entry, so discovery would search every module again on every message.
   *
   * entity_type.manager is excluded by the caller: its useCaches(FALSE) also
   * drops every entity handler (EntityTypeManager::useCaches()), which would
   * rebuild entity storages on every message.
   */
  private static function reloadDefinitions(CachedDiscoveryInterface $manager): void {
    $manager->useCaches(FALSE);
    $manager->useCaches(TRUE);
  }

}
