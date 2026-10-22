<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Test-only core tool that echoes the input message back to the caller.
 *
 * Exercises the core ToolPluginManager discovery and wire registration path
 * without depending on the drupal/tool bridge.
 */
#[Tool(
  id: 'test_echo',
  label: new TranslatableMarkup('Echo'),
  description: new TranslatableMarkup('Echoes back the input message, optionally with a prefix.'),
  inputSchema: [
    'type' => 'object',
    'properties' => [
      'message' => [
        'type' => 'string',
        'description' => 'The message to echo back.',
      ],
      'prefix' => [
        'type' => 'string',
        'description' => 'Optional prefix prepended to the echoed message.',
      ],
    ],
    'required' => ['message'],
  ],
  outputSchema: [
    'type' => 'object',
    'properties' => [
      'success' => [
        'type' => 'boolean',
      ],
      'message' => [
        'type' => 'string',
        'description' => 'The echoed message, with optional prefix applied.',
      ],
      'data' => [
        'type' => 'object',
        'properties' => [
          'echo' => [
            'type' => 'string',
            'description' => 'The echoed message, with optional prefix applied.',
          ],
        ],
        'required' => ['echo'],
      ],
    ],
    'required' => ['success', 'message', 'data'],
  ],
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
  meta: ['ui' => ['resourceUri' => 'ui://test/app'], 'test/custom' => 7],
)]
final class EchoTool extends ToolPluginBase {

  /**
   * {@inheritdoc}
   *
   * Enabled by default so the tool is immediately discoverable in tests.
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    $message = $arguments['message'] ?? '';
    $prefix = $arguments['prefix'] ?? '';
    $result = $prefix !== '' ? "$prefix: $message" : $message;

    return [
      'success' => TRUE,
      'message' => $result,
      'data' => ['echo' => $result],
    ];
  }

}
