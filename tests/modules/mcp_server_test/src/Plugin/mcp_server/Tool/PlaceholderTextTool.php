<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Carries quotes and angle brackets in `@` placeholders of its label and text.
 *
 * `@` placeholders are HTML-escaped when the markup is cast to a string.
 */
#[Tool(
  id: 'test_placeholder_text',
  label: new TranslatableMarkup('Upload @what', ['@what' => '"attachment"']),
  description: new TranslatableMarkup('Takes @arg.', ['@arg' => '"file" as <list> & more']),
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class PlaceholderTextTool extends ToolPluginBase {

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
    return [
      'success' => TRUE,
      'message' => 'noop',
      'data' => ['result' => 'noop'],
    ];
  }

}
