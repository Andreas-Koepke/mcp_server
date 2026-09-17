<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;

/**
 * Manages prompt and resource argument completion provider plugins.
 */
final class ArgumentCompletionProviderManager extends DefaultPluginManager {

  /**
   * Constructs an ArgumentCompletionProviderManager object.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/mcp_server/ArgumentCompletionProvider',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\ArgumentCompletionProviderInterface',
      'Drupal\mcp_server\Attribute\ArgumentCompletionProvider'
    );

    // Use attribute-based discovery for PHP 8 attributes.
    $this->discovery = new AttributeClassDiscovery(
      $this->subdir,
      $namespaces,
      'Drupal\mcp_server\Attribute\ArgumentCompletionProvider'
    );

    $this->alterInfo('mcp_server_argument_completion_provider');
    $this->setCacheBackend(
      $cache_backend,
      'mcp_server_argument_completion_provider_plugins',
    );
  }

}
