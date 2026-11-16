<?php

declare(strict_types=1);

namespace Drupal\mcp_server_lock_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Schema\Elicitation\ElicitationSchema;
use Mcp\Schema\Elicitation\StringSchemaDefinition;
use Mcp\Server\ClientGateway;

/**
 * A test tool that elicits a color and runs a test callback on the answer.
 *
 * The callback runs after the answer is read and before the tool returns,
 * so a test can arm what happens during the save that follows. It is static
 * because the plugin instance is built inside the server.
 */
#[Tool(
  id: 'test_hooked_eliciting',
  label: new TranslatableMarkup('Hooked eliciting'),
  description: new TranslatableMarkup('Asks the client for a color, runs a test callback, and returns the color.'),
  inputSchema: [
    'type' => 'object',
    'properties' => [],
  ],
)]
final class HookedElicitingTool extends ToolPluginBase {

  /**
   * Runs once the elicitation is answered, then is cleared.
   */
  public static ?\Closure $afterAnswer = NULL;

  /**
   * {@inheritdoc}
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
    $after_answer = self::$afterAnswer;
    self::$afterAnswer = NULL;
    if ($after_answer !== NULL) {
      $after_answer();
    }
    $color = (string) ($result->content['color'] ?? '');
    return [
      'success' => $result->isAccepted(),
      'message' => $color,
      'data' => ['color' => $color],
    ];
  }

}
