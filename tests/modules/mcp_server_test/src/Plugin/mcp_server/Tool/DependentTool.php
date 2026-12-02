<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * A test tool declaring module dependencies beyond its provider.
 *
 * Not enabled by default, so it never appears on the wire in other tests;
 * McpServerTest uses its definition to assert that a server listing it
 * depends on the declared modules, not only the provider.
 */
#[Tool(
  id: 'test_dependent',
  label: new TranslatableMarkup('Dependent'),
  description: new TranslatableMarkup('A test tool that declares a module dependency.'),
  module_dependencies: ['user'],
  inputSchema: [
    'type' => 'object',
    'properties' => [],
  ],
)]
final class DependentTool extends ToolPluginBase {

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    return ['success' => TRUE];
  }

}
