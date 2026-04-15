<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;

/**
 * Interface for Notification provider plugins.
 *
 * Returns notifications provided by this plugin. Phase 1 ships the
 * contract only; no providers exist.
 */
interface NotificationProviderInterface extends PluginInspectionInterface {

  /**
   * Returns notifications provided by this plugin.
   *
   * @return iterable
   *   An iterable of notification definitions.
   */
  public function getNotifications(): iterable;

}
