<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Test-only core tool that declares no input parameters.
 *
 * Omits the `inputSchema:` keyword so the definition carries an empty schema,
 * exercising the factory's object-schema normalization for tools without
 * inputs.
 */
#[Tool(
  id: 'test_no_input',
  label: new TranslatableMarkup('No Input'),
  description: new TranslatableMarkup('Returns a fixed payload.'),
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class NoInputTool extends ToolPluginBase {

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
