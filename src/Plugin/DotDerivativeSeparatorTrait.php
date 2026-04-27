<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Plugin\Discovery\AttributeDiscoveryWithAnnotations;
use Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator;

/**
 * Wraps plugin discovery in DotDerivativeDiscoveryDecorator.
 *
 * Consumers must extend \Drupal\Core\Plugin\DefaultPluginManager. The trait
 * overrides DefaultPluginManager::getDiscovery() so derivative plugin IDs are
 * encoded with `.` instead of `:`, producing valid MCP wire names.
 *
 * @see \Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator
 */
trait DotDerivativeSeparatorTrait {

  /**
   * {@inheritdoc}
   */
  protected function getDiscovery() {
    $existing = parent::getDiscovery();
    if (!$existing instanceof DotDerivativeDiscoveryDecorator) {
      $discovery = new AttributeDiscoveryWithAnnotations(
        $this->subdir,
        $this->namespaces,
        $this->pluginDefinitionAttributeName,
        $this->pluginDefinitionAnnotationName,
        $this->additionalAnnotationNamespaces,
      );
      $this->discovery = new DotDerivativeDiscoveryDecorator($discovery);
    }
    return $this->discovery;
  }

}
