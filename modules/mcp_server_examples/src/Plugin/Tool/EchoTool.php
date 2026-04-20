<?php

declare(strict_types=1);

namespace Drupal\mcp_server_examples\Plugin\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Mcp\Server\ClientGateway;

/**
 * Example tool that echoes the input message back to the caller.
 */
#[Tool(
  id: 'echo',
  label: new TranslatableMarkup('Echo'),
  description: new TranslatableMarkup('Echoes back the input message, optionally with a prefix.'),
)]
final class EchoTool extends ToolPluginBase {

  /**
   * {@inheritdoc}
   *
   * Example tools default to enabled so that a freshly installed examples
   * module is immediately usable without extra configuration steps.
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getTools(): array {
    return [
      [
        'id' => 'echo',
        'name' => 'echo',
        'title' => $this->t('Echo'),
        'description' => (string) $this->t('Echoes back the input message, optionally with a prefix.'),
        'inputSchema' => [
          'type' => 'object',
          'properties' => [
            'message' => [
              'type' => 'string',
              'description' => (string) $this->t('The message to echo back.'),
            ],
            'prefix' => [
              'type' => 'string',
              'description' => (string) $this->t('Optional prefix prepended to the echoed message.'),
            ],
          ],
          'required' => ['message'],
        ],
        'readOnly' => TRUE,
        'destructive' => FALSE,
        'idempotent' => TRUE,
        'openWorld' => FALSE,
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array {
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
