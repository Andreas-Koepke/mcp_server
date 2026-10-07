<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Plugin\Discovery\AnnotatedClassDiscovery;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;
use Drupal\Core\Plugin\Discovery\AttributeDiscoveryWithAnnotations;
use Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator;

/**
 * Wraps plugin discovery in WireSafeDerivativeDiscoveryDecorator.
 *
 * Consumers must extend \Drupal\Core\Plugin\DefaultPluginManager. The trait
 * overrides DefaultPluginManager::getDiscovery() so derivative plugin IDs are
 * encoded with a wire-name-safe separator instead of `:`, producing valid MCP
 * wire names.
 *
 * @internal
 *
 * @see \Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator
 */
trait WireSafeDerivativeSeparatorTrait {

  /**
   * {@inheritdoc}
   */
  protected function getDiscovery() {
    if (!$this->discovery) {
      if (isset($this->pluginDefinitionAttributeName) && isset($this->pluginDefinitionAnnotationName)) {
        $discovery = new AttributeDiscoveryWithAnnotations(
          $this->subdir,
          $this->namespaces,
          $this->pluginDefinitionAttributeName,
          $this->pluginDefinitionAnnotationName,
          $this->additionalAnnotationNamespaces,
        );
      }
      elseif (isset($this->pluginDefinitionAttributeName)) {
        $discovery = new AttributeClassDiscovery(
          $this->subdir,
          $this->namespaces,
          $this->pluginDefinitionAttributeName,
        );
      }
      else {
        $discovery = new AnnotatedClassDiscovery(
          $this->subdir,
          $this->namespaces,
          $this->pluginDefinitionAnnotationName,
          $this->additionalAnnotationNamespaces,
        );
      }
      $this->discovery = new WireSafeDerivativeDiscoveryDecorator($discovery);
    }
    return $this->discovery;
  }

}
