<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Declares an empty object schema in every nested schema position.
 *
 * Each empty `properties` map below is an empty PHP array. Without recursive
 * normalization the factory emits it as `[]`, which is not a JSON Schema
 * object, so strict clients reject the tool definition (#3585919). The
 * `dependencies` map carries both forms the keyword allows: a sub-schema and
 * a list of property names.
 */
#[Tool(
  id: 'test_nested_schema',
  label: new TranslatableMarkup('Nested Schema'),
  description: new TranslatableMarkup('Accepts free-form objects in nested schema positions.'),
  inputSchema: [
    'type' => 'object',
    'properties' => [
      'opts' => ['type' => 'object', 'properties' => []],
      'tags' => [
        'type' => 'array',
        'items' => ['type' => 'object', 'properties' => []],
      ],
      'extra' => [
        'type' => 'object',
        'additionalProperties' => ['type' => 'object', 'properties' => []],
      ],
      'choice' => [
        'anyOf' => [
          ['type' => 'object', 'properties' => []],
          ['type' => 'string'],
        ],
      ],
      'ref' => ['$ref' => '#/$defs/empty'],
      'blob' => [
        'type' => 'string',
        'contentMediaType' => 'application/json',
        'contentSchema' => ['type' => 'object', 'properties' => []],
      ],
    ],
    '$defs' => [
      'empty' => ['type' => 'object', 'properties' => []],
    ],
    'dependencies' => [
      'opts' => ['type' => 'object', 'properties' => []],
      'tags' => ['opts'],
    ],
  ],
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class NestedSchemaTool extends ToolPluginBase {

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
      'data' => ['result' => $arguments],
    ];
  }

}
