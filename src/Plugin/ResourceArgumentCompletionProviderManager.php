<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;

/**
 * Manages Resource Argument Completion Provider plugins.
 */
final class ResourceArgumentCompletionProviderManager extends DefaultPluginManager {

  /**
   * Constructs a ResourceArgumentCompletionProviderManager object.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/ResourceArgumentCompletionProvider',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\ResourceArgumentCompletionProviderInterface',
      'Drupal\mcp_server\Attribute\ResourceArgumentCompletionProvider'
    );

    // Use attribute-based discovery for PHP 8 attributes.
    $this->discovery = new AttributeClassDiscovery(
      $this->subdir,
      $namespaces,
      'Drupal\mcp_server\Attribute\ResourceArgumentCompletionProvider'
    );

    $this->alterInfo('mcp_server_resource_argument_completion_provider');
    $this->setCacheBackend($cache_backend, 'mcp_server_resource_argument_completion_provider_plugins');
  }

}
