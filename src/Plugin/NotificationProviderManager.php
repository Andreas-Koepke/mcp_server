<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;

/**
 * Manages Notification provider plugins.
 *
 * This plugin manager discovers and manages notification provider
 * plugins that declare which MCP notifications can be emitted.
 */
final class NotificationProviderManager extends DefaultPluginManager {

  /**
   * Constructs a NotificationProviderManager object.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/mcp_server/Notification',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\NotificationProviderInterface',
      'Drupal\mcp_server\Attribute\Notification'
    );

    // Use attribute-based discovery for PHP 8 attributes.
    $this->discovery = new AttributeClassDiscovery(
      $this->subdir,
      $namespaces,
      'Drupal\mcp_server\Attribute\Notification'
    );

    $this->alterInfo('mcp_server_notification');
    $this->setCacheBackend($cache_backend, 'mcp_server_notification_plugins', ['mcp_server:notifications']);
  }

}
