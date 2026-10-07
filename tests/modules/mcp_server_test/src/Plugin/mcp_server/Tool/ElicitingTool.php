<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Schema\Elicitation\ElicitationSchema;
use Mcp\Schema\Elicitation\StringSchemaDefinition;
use Mcp\Server\ClientGateway;

/**
 * Test-only tool that asks the client for a color and returns the answer.
 *
 * Drives a ClientGateway::elicit() round trip over HTTP.
 */
#[Tool(
  id: 'test_eliciting',
  label: new TranslatableMarkup('Eliciting'),
  description: new TranslatableMarkup('Asks the client for a color and returns it.'),
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class ElicitingTool extends ToolPluginBase {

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
    $result = $gateway->elicit(
      'Pick a color.',
      new ElicitationSchema(['color' => new StringSchemaDefinition('Color')], ['color']),
    );

    $color = (string) ($result->content['color'] ?? '');
    return [
      'success' => $result->isAccepted(),
      'message' => $color,
      'data' => ['color' => $color],
    ];
  }

}
