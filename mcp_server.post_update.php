<?php

/**
 * @file
 * Post update functions for MCP Server.
 */

declare(strict_types=1);

use Drupal\mcp_server\Entity\McpServer;

/**
 * Moves the handshake settings onto a default mcp_server entity.
 *
 * Sites that installed before servers were config entities have no
 * mcp_server.server.default, and config/install is not applied on update, so
 * /mcp would 404 for them. Their settings values become that entity so the
 * base path answers exactly as before, then the keys nothing reads any more
 * leave mcp_server.settings, which is now FullyValidatable.
 */
function mcp_server_post_update_create_default_server(): void {
  $settings = \Drupal::configFactory()->getEditable('mcp_server.settings');
  if (McpServer::load('default') === NULL) {
    // The 2.x install default was '', the entity default is NULL; both mean
    // "no instructions", so an untouched site ends up identical to a fresh
    // install.
    $instructions = $settings->get('server_instructions');
    $server_name = $settings->get('server_name');
    $server_version = $settings->get('server_version');
    $pagination_limit = $settings->get('pagination_limit');
    McpServer::create([
      'id' => 'default',
      'label' => is_string($server_name) && $server_name !== '' ? $server_name : 'Drupal MCP Server',
      'server_version' => is_string($server_version) && $server_version !== '' ? $server_version : '1.0.0',
      'server_instructions' => is_string($instructions) && $instructions !== '' ? $instructions : NULL,
      'pagination_limit' => is_int($pagination_limit) && $pagination_limit > 0 ? $pagination_limit : 50,
    ])->save();
  }

  foreach (['server_name', 'server_version', 'server_instructions', 'pagination_limit', 'pending'] as $key) {
    $settings->clear($key);
  }
  if (!is_string($settings->get('default_server'))) {
    $settings->set('default_server', 'default');
  }
  $settings->save();
}
