<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin\Discovery;

use Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator;

/**
 * Encodes derivative plugin IDs with a wire-name-safe separator.
 *
 * Drupal core's DerivativeDiscoveryDecorator hardcodes `:` in
 * encodePluginId() and decodePluginId(). The MCP spec's NameValidator rejects
 * `:`, and stricter clients (Claude Desktop, OpenAI, GitHub Copilot) reject
 * `.` and `-` as well, accepting only `^[a-zA-Z0-9_]{1,64}$`. A double
 * underscore satisfies every client and stays distinct from the single
 * underscores common in machine names. Subclassing the container-aware
 * decorator preserves dependency injection for derivers while changing the
 * wire-name separator.
 *
 * @see \Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator
 * @see \Drupal\Component\Plugin\Discovery\DerivativeDiscoveryDecorator::encodePluginId()
 * @see \Drupal\Component\Plugin\Discovery\DerivativeDiscoveryDecorator::decodePluginId()
 */
final class WireSafeDerivativeDiscoveryDecorator extends ContainerDerivativeDiscoveryDecorator {

  /**
   * Wire-name-safe separator between base plugin id and derivative id.
   */
  public const SEPARATOR = '__';

  /**
   * {@inheritdoc}
   */
  protected function encodePluginId($base_plugin_id, $derivative_id) {
    if ($derivative_id) {
      return $base_plugin_id . self::SEPARATOR . $derivative_id;
    }
    return $base_plugin_id;
  }

  /**
   * {@inheritdoc}
   */
  protected function decodePluginId($plugin_id) {
    if (strpos($plugin_id, self::SEPARATOR)) {
      return explode(self::SEPARATOR, $plugin_id, 2);
    }
    return [$plugin_id, ''];
  }

}
