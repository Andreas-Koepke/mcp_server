<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Plugin\Derivative;

use Drupal\Component\Plugin\Derivative\DeriverBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\Discovery\ContainerDeriverInterface;
use Drupal\mcp_server\Definition\ToolDefinition as McpToolDefinition;
use Drupal\tool\Tool\ToolDefinition;
use Drupal\tool\Tool\ToolManager;
use Drupal\tool\TypedData\InputDefinitionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Emits one ToolApi plugin derivative per enabled McpToolConfig entity.
 */
final class McpToolConfigDeriver extends DeriverBase implements ContainerDeriverInterface {

  /**
   * Constructs an McpToolConfigDeriver.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ToolManager $toolManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, $base_plugin_id): static {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('plugin.manager.tool'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * @param array|\Drupal\Component\Plugin\Definition\PluginDefinitionInterface $base_plugin_definition
   *   The base plugin definition. Typed McpToolDefinition is required for
   *   this deriver to emit derivatives.
   *
   * @return array<string, \Drupal\mcp_server\Definition\ToolDefinition>
   *   Derivative definitions keyed by derivative ID.
   */
  public function getDerivativeDefinitions($base_plugin_definition): array {
    $this->derivatives = [];
    if (!$base_plugin_definition instanceof McpToolDefinition) {
      return [];
    }
    $storage = $this->entityTypeManager->getStorage('mcp_tool_config');

    foreach ($storage->loadMultiple() as $config) {
      if (!$config->status()) {
        continue;
      }
      $id = $config->id();
      $tool_id = $config->getToolId();

      try {
        $tool_definition = $this->toolManager->getDefinition(
          $tool_id,
          FALSE,
        );
      }
      catch (\Exception) {
        // Skip configs whose Tool API tool is unavailable.
        continue;
      }

      if (!$tool_definition instanceof ToolDefinition) {
        continue;
      }

      $description = !empty($config->getDescription())
        ? $config->getDescription()
        : (string) $tool_definition->getDescription();

      $this->derivatives[$id] = $base_plugin_definition->withDerivative(
        derivativeId: $id,
        toolId: $tool_id,
        mcpToolConfigId: $id,
        description: $description,
        inputSchema: $this->convertToMcpSchema($tool_definition),
        destructive: $tool_definition->isDestructive(),
      );
    }

    return $this->derivatives;
  }

  /**
   * Converts Tool API schema to MCP parameter schema.
   */
  private function convertToMcpSchema(ToolDefinition $definition): array {
    return $this->convertToMcpSchemaFromDefinitions(
      $definition->getInputDefinitions()
    );
  }

  /**
   * Converts input definitions to MCP schema.
   */
  private function convertToMcpSchemaFromDefinitions(iterable $definitions): array {
    $properties = [];
    $required = [];

    foreach ($definitions as $name => $input_definition) {
      $property_schema = $this->convertInputDefinitionToSchema($input_definition);
      $properties[$name] = $property_schema;

      if ($input_definition->isRequired()) {
        $required[] = $name;
      }
    }

    $schema = [
      'type' => 'object',
      'properties' => $properties,
    ];

    if (!empty($required)) {
      $schema['required'] = $required;
    }

    return $schema;
  }

  /**
   * Converts an InputDefinition to a JSON Schema property.
   */
  private function convertInputDefinitionToSchema(InputDefinitionInterface $definition): array {
    $data_type = $definition->getDataType();
    $schema = [];

    $type_map = [
      'string' => 'string',
      'integer' => 'integer',
      'float' => 'number',
      'boolean' => 'boolean',
      'email' => 'string',
      'uri' => 'string',
      'datetime_iso8601' => 'string',
      'timestamp' => 'integer',
      'list' => 'array',
      'map' => 'object',
    ];

    if (str_starts_with($data_type, 'entity:') ||
        str_starts_with($data_type, 'entity_reference:') ||
        $data_type === 'entity') {
      $schema['type'] = 'string';
      $schema['description'] = 'Entity objects should be passed using an'
        . ' artifact token (e.g. {{entity:*}}) provided by a previous tool'
        . ' call.';
    }
    elseif (isset($type_map[$data_type])) {
      $schema['type'] = $type_map[$data_type];
    }
    else {
      $schema['type'] = 'string';
    }

    $description = $definition->getDescription();
    if ($description) {
      $existing = $schema['description'] ?? '';
      $schema['description'] = $existing
        ? $existing . ' ' . (string) $description
        : (string) $description;
    }

    $constraints = $definition->getConstraints();
    foreach ($constraints as $constraint_name => $constraint_config) {
      match ($constraint_name) {
        'Length' => $this->addLengthConstraints($schema, $constraint_config),
        'Range' => $this->addRangeConstraints($schema, $constraint_config),
        'Regex' => $this->addRegexConstraint($schema, $constraint_config),
        'AllowedValues' => $this->addEnumConstraint($schema, $constraint_config),
        default => NULL,
      };
    }

    return $schema;
  }

  /**
   * Adds length constraints to schema.
   */
  private function addLengthConstraints(array &$schema, array|object $constraint): void {
    $min = is_array($constraint) ? ($constraint['min'] ?? NULL) : ($constraint->min ?? NULL);
    $max = is_array($constraint) ? ($constraint['max'] ?? NULL) : ($constraint->max ?? NULL);

    if ($min !== NULL) {
      $schema['minLength'] = $min;
    }
    if ($max !== NULL) {
      $schema['maxLength'] = $max;
    }
  }

  /**
   * Adds range constraints to schema.
   */
  private function addRangeConstraints(array &$schema, array|object $constraint): void {
    $min = is_array($constraint) ? ($constraint['min'] ?? NULL) : ($constraint->min ?? NULL);
    $max = is_array($constraint) ? ($constraint['max'] ?? NULL) : ($constraint->max ?? NULL);

    if ($min !== NULL) {
      $schema['minimum'] = $min;
    }
    if ($max !== NULL) {
      $schema['maximum'] = $max;
    }
  }

  /**
   * Adds regex pattern constraint to schema.
   */
  private function addRegexConstraint(array &$schema, array|object $constraint): void {
    $pattern = is_array($constraint)
      ? ($constraint['pattern'] ?? NULL)
      : ($constraint->pattern ?? NULL);

    if ($pattern !== NULL) {
      $schema['pattern'] = $pattern;
    }
  }

  /**
   * Adds enum constraint to schema.
   */
  private function addEnumConstraint(array &$schema, array|object $constraint): void {
    $choices = is_array($constraint)
      ? ($constraint['choices'] ?? NULL)
      : ($constraint->choices ?? NULL);

    if (is_array($choices) && !empty($choices)) {
      $schema['enum'] = array_values($choices);
    }
  }

}
