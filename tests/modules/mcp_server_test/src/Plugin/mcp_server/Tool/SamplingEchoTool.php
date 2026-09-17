<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\ClientGatewayAwareInterface;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Traits\McpToolSamplingTrait;
use Mcp\Server\ClientGateway;

/**
 * Test-only core tool that exercises the MCP sampling trait.
 *
 * Uses the mcp_server core Tool attribute (not the drupal/tool bridge) so the
 * McpToolSamplingTrait execution path stays covered inside this project after
 * the drupal/tool fixtures moved to mcp_server_tool_bridge.
 */
#[Tool(
  id: 'test_sampling',
  label: new TranslatableMarkup('Sampling Echo'),
  description: new TranslatableMarkup('Requests LLM sampling from the client and returns the response text.'),
  inputSchema: [
    'type' => 'object',
    'properties' => [
      'prompt' => [
        'type' => 'string',
        'description' => 'The prompt to send for sampling.',
      ],
    ],
    'required' => ['prompt'],
  ],
  outputSchema: [
    'type' => 'object',
    'properties' => [
      'response' => [
        'type' => 'string',
        'description' => 'The sampled response text.',
      ],
    ],
    'required' => ['response'],
  ],
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: FALSE,
  openWorld: TRUE,
)]
final class SamplingEchoTool extends ToolPluginBase implements ClientGatewayAwareInterface {

  use McpToolSamplingTrait;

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
    $this->setClientGateway($gateway);
    $result = $this->sample($arguments['prompt'] ?? '', 500);

    return [
      'success' => TRUE,
      'message' => (string) $this->t('Sampling completed'),
      'data' => ['response' => $result->content->text],
    ];
  }

}
