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
 * Test-only tool that asks the client two questions in one call.
 *
 * On protocol 2026-07-28 each question is a round of the same tools/call, and
 * the first answer reaches the last round only through the signed
 * requestState.
 */
#[Tool(
  id: 'test_eliciting_twice',
  label: new TranslatableMarkup('Eliciting twice'),
  description: new TranslatableMarkup('Asks the client for a color and a size and returns both.'),
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class ElicitingTwiceTool extends ToolPluginBase {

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
    $color = $gateway->elicit(
      'Pick a color.',
      new ElicitationSchema(['color' => new StringSchemaDefinition('Color')], ['color']),
      key: 'color',
    );
    $size = $gateway->elicit(
      'Pick a size.',
      new ElicitationSchema(['size' => new StringSchemaDefinition('Size')], ['size']),
      key: 'size',
    );

    return [
      'success' => $color->isAccepted() && $size->isAccepted(),
      'message' => 'Answered both questions.',
      'data' => [
        'color' => (string) ($color->content['color'] ?? ''),
        'size' => (string) ($size->content['size'] ?? ''),
      ],
    ];
  }

}
