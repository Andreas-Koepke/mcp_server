<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Test tool whose enabled check is misconfigured.
 */
#[Tool(
  id: 'test_throwing_enabled',
  label: new TranslatableMarkup('Throwing enabled check'),
  description: new TranslatableMarkup('Throws while checking whether it is enabled.'),
)]
final class ThrowingEnabledTool extends ToolPluginBase {

  /**
   * {@inheritdoc}
   */
  public function isEnabled(): bool {
    throw new \RuntimeException('The test tool is misconfigured.');
  }

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    return [];
  }

}
