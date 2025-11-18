<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;

/**
 * Manages Prompt Argument Completion Provider plugins.
 */
final class PromptArgumentCompletionProviderManager extends DefaultPluginManager {

  /**
   * Constructs a PromptArgumentCompletionProviderManager object.
   *
   * @param \Traversable $namespaces
   *   An object that implements \Traversable which contains the root paths
   *   keyed by the corresponding namespace to look for plugin implementations.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   Cache backend instance to use.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler.
   */
  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/PromptArgumentCompletionProvider',
      $namespaces,
      $module_handler,
      'Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderInterface',
      'Drupal\mcp_server\Annotation\PromptArgumentCompletionProvider'
    );

    // Use attribute-based discovery for PHP 8 attributes.
    $this->discovery = new AttributeClassDiscovery(
      $this->subdir,
      $namespaces,
      'Drupal\mcp_server\Annotation\PromptArgumentCompletionProvider'
    );

    $this->setCacheBackend($cache_backend, 'mcp_server_prompt_argument_completion_provider_plugins');
    $this->alterInfo('mcp_server_prompt_argument_completion_provider');
  }

}
