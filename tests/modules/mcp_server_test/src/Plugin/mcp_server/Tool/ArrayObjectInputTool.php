<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Test-only core tool whose empty properties map is an \ArrayObject.
 *
 * Tool API's serializer writes a tool without inputs this way, so the
 * factory has to hand the SDK an object it accepts.
 */
#[Tool(
  id: 'test_array_object_input',
  label: new TranslatableMarkup('ArrayObject Input'),
  description: new TranslatableMarkup('Returns a fixed payload.'),
  inputSchema: [
    'type' => 'object',
    'properties' => new \ArrayObject(),
  ],
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class ArrayObjectInputTool extends ToolPluginBase {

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
    return [
      'success' => TRUE,
      'message' => 'noop',
      'data' => ['result' => 'noop'],
    ];
  }

}
