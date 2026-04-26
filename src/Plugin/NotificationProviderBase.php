<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Plugin\PluginBase;

/**
 * Base class for Notification provider plugins.
 *
 * Provides a default empty implementation so concrete plugins
 * only need to override what they supply.
 */
abstract class NotificationProviderBase extends PluginBase implements NotificationProviderInterface {

  /**
   * Encoded derivative separator matching DotDerivativeDiscoveryDecorator.
   */
  public const DERIVATIVE_SEPARATOR = '.';

  /**
   * {@inheritdoc}
   */
  public function getNotifications(): iterable {
    return [];
  }

}
