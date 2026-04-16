<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Plugin\Tool;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use Drupal\mcp_server_tool_bridge\Plugin\Derivative\McpToolConfigDeriver;
use Drupal\tool\Tool\ToolDefinition;
use Drupal\tool\Tool\ToolInterface;
use Drupal\tool\Tool\ToolManager;
use Drupal\tool\TypedData\InputDefinitionInterface;
use Drupal\tool\TypedData\InputDefinitionRefinerInterface;
use Drupal\tool\TypedData\ListInputDefinition;
use Drupal\tool\TypedData\MapInputDefinition;
use Mcp\Server\ClientGateway;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Tool plugin that exposes Tool API tools through mcp_server.
 *
 * Each enabled McpToolConfig entity is surfaced as a distinct derivative by
 * McpToolConfigDeriver. The derivative definition carries the MCP tool name,
 * the backing Tool API tool ID, and an optional description override, so each
 * derivative acts as a self-contained binding between one MCP tool and one
 * Tool API tool.
 */
#[Tool(
  id: 'tool_api',
  label: new TranslatableMarkup('Tool API'),
  description: new TranslatableMarkup('Provides Tool API tools through the MCP protocol.'),
  module_dependencies: ['tool'],
  deriver: McpToolConfigDeriver::class,
)]
final class ToolApi extends ToolPluginBase {

  /**
   * Constructs a ToolApi object.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    AccountProxyInterface $currentUser,
    private readonly ToolManager $toolManager,
    private readonly LoggerChannelInterface $logger,
    private readonly PrivateTempStoreFactory $tempStoreFactory,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $currentUser);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition,
  ): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_user'),
      $container->get('plugin.manager.tool'),
      $container->get('logger.factory')->get('mcp_server_tool_bridge'),
      $container->get('tempstore.private'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * Derivatives are only emitted for enabled McpToolConfig entities; any
   * instance that reaches runtime is therefore enabled.
   */
  public function isEnabled(): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getTools(): array {
    $mcp_tool_name = $this->pluginDefinition['mcp_tool_name'] ?? NULL;
    $tool_id = $this->pluginDefinition['tool_id'] ?? NULL;
    if ($mcp_tool_name === NULL || $tool_id === NULL) {
      return [];
    }

    try {
      $definition = $this->toolManager->getDefinition(
        $this->resolveToolApiId($tool_id),
        FALSE,
      );
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to load Tool API definition @id: @message', [
        '@id' => $tool_id,
        '@message' => $e->getMessage(),
      ]);
      return [];
    }

    if (!$definition instanceof ToolDefinition) {
      return [];
    }

    $description = $this->pluginDefinition['description']
      ?? (string) $definition->getDescription();

    return [
      [
        'id' => $mcp_tool_name,
        'name' => $mcp_tool_name,
        'description' => $description,
        'inputSchema' => $this->convertToMcpSchema($definition),
        'destructive' => $definition->isDestructive(),
        'readOnly' => FALSE,
        'idempotent' => FALSE,
        'openWorld' => TRUE,
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getRegistrations(): iterable {
    $mcp_tool_name = $this->pluginDefinition['mcp_tool_name'] ?? NULL;
    $tool_id = $this->pluginDefinition['tool_id'] ?? NULL;
    $derivative_id = $this->getDerivativeId();
    if ($mcp_tool_name === NULL || $tool_id === NULL || $derivative_id === NULL) {
      return;
    }

    try {
      $definition = $this->toolManager->getDefinition(
        $this->resolveToolApiId($tool_id),
        FALSE,
      );
    }
    catch (\Exception $e) {
      $this->logger->warning(
        'MCP tool config @id references missing Tool API tool @tool: @message',
        [
          '@id' => $derivative_id,
          '@tool' => $tool_id,
          '@message' => $e->getMessage(),
        ],
      );
      return;
    }

    if (!$definition instanceof ToolDefinition) {
      return;
    }

    $description = $this->pluginDefinition['description']
      ?? (string) $definition->getDescription();

    $config_entity = NULL;
    try {
      $config_entity = $this->entityTypeManager
        ->getStorage('mcp_tool_config')
        ->load($derivative_id);
    }
    catch (\Exception) {
      // Best-effort: registration proceeds without the config entity.
    }

    yield new ToolRegistration(
      mcpName: $mcp_tool_name,
      description: $description,
      inputSchema: $this->convertToMcpSchema($definition),
      pluginId: $this->getPluginId(),
      configEntity: $config_entity instanceof McpToolConfig ? $config_entity : NULL,
    );
  }

  /**
   * Returns the deriver-emitted derivative ID, if any.
   */
  private function getDerivativeId(): ?string {
    $plugin_id = $this->getPluginId();
    if (!str_contains($plugin_id, ':')) {
      return NULL;
    }
    [, $derivative_id] = explode(':', $plugin_id, 2);
    return $derivative_id !== '' ? $derivative_id : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array {
    $tool_id = $this->pluginDefinition['tool_id']
      ?? ($registration?->configEntity instanceof McpToolConfig
        ? $registration->configEntity->getToolId()
        : $toolId);
    $plugin_id = $this->resolveToolApiId($tool_id);

    try {
      $tool = $this->toolManager->createInstance($plugin_id);

      if (!$tool instanceof ToolInterface) {
        return [
          'success' => FALSE,
          'message' => "Tool plugin $plugin_id does not implement ToolInterface.",
          'data' => [],
        ];
      }

      foreach ($tool->getInputDefinitions() as $name => $definition) {
        if (isset($arguments[$name])) {
          $arguments[$name] = $this->upcastArgument($arguments[$name], $definition);
          $tool->setInputValue($name, $arguments[$name]);
        }
      }

      if (!$tool->access()) {
        return [
          'success' => FALSE,
          'message' => 'Tool plugin access denied.',
          'data' => [],
        ];
      }

      $tool->execute();

      $result = $tool->getResult();
      $output_data = [];

      if ($result->isSuccess()) {
        if ($tool_output = $tool->getOutputValues()) {
          $output_data = $this->downcastEntityValues($tool_output);
        }
        elseif ($context_values = $result->getContextValues()) {
          $output_data = $this->downcastEntityValues($context_values);
        }
      }

      return [
        'success' => $result->isSuccess(),
        'message' => (string) $result->getMessage(),
        'data' => $output_data,
      ];
    }
    catch (\Exception $e) {
      $error_message = 'Tool plugin execution failed: ' . $e->getMessage();

      if (isset($tool) && $tool instanceof InputDefinitionRefinerInterface) {
        $input_schema = $this->convertToMcpSchemaFromDefinitions($tool->getInputDefinitions());
        $error_message .= "\nThe tool input schema should match: " . json_encode($input_schema);
      }

      $this->logger->error('Tool execution failed for @tool: @message', [
        '@tool' => $plugin_id,
        '@message' => $e->getMessage(),
      ]);

      return [
        'success' => FALSE,
        'message' => $error_message,
        'data' => [],
      ];
    }
  }

  /**
   * Resolves a stored tool_id to a Tool API plugin ID.
   *
   * Historically stored IDs use the "plugin_id___tool_name" form; the legacy
   * "tool_api:" prefix and triple-underscore separator are still accepted so
   * previously-stored configs keep resolving.
   */
  private function resolveToolApiId(string $stored_id): string {
    $prefix = 'tool_api:';
    if (str_starts_with($stored_id, $prefix)) {
      $stored_id = substr($stored_id, strlen($prefix));
    }
    return str_replace('___', ':', $stored_id);
  }

  /**
   * Converts Tool API schema to MCP parameter schema.
   */
  protected function convertToMcpSchema(ToolDefinition $definition): array {
    return $this->convertToMcpSchemaFromDefinitions($definition->getInputDefinitions());
  }

  /**
   * Converts input definitions to MCP schema.
   */
  protected function convertToMcpSchemaFromDefinitions(array $input_definitions): array {
    $properties = [];
    $required = [];

    foreach ($input_definitions as $name => $input_definition) {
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
  protected function convertInputDefinitionToSchema(InputDefinitionInterface $definition): array {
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
      $schema['description'] = 'Entity objects should be passed using an artifact token (e.g. {{entity:*}}) provided by a previous tool call.';
    }
    elseif (isset($type_map[$data_type])) {
      $schema['type'] = $type_map[$data_type];
    }
    else {
      $schema['type'] = 'string';
      $this->logger->warning('Unknown data type @type mapped to string', ['@type' => $data_type]);
    }

    $description = $definition->getDescription();
    if ($description) {
      $existing = $schema['description'] ?? '';
      $schema['description'] = $existing ? $existing . ' ' . (string) $description : (string) $description;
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
  protected function addLengthConstraints(array &$schema, array|object $constraint): void {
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
  protected function addRangeConstraints(array &$schema, array|object $constraint): void {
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
  protected function addRegexConstraint(array &$schema, array|object $constraint): void {
    $pattern = is_array($constraint) ? ($constraint['pattern'] ?? NULL) : ($constraint->pattern ?? NULL);

    if ($pattern !== NULL) {
      $schema['pattern'] = $pattern;
    }
  }

  /**
   * Adds enum constraint to schema.
   */
  protected function addEnumConstraint(array &$schema, array|object $constraint): void {
    $choices = is_array($constraint) ? ($constraint['choices'] ?? NULL) : ($constraint->choices ?? NULL);

    if (is_array($choices) && !empty($choices)) {
      $schema['enum'] = array_values($choices);
    }
  }

  /**
   * Upcasts a value according to the input definition.
   */
  protected function upcastArgument(mixed $argument, mixed $definition): mixed {
    if ($definition instanceof InputDefinitionInterface && ($definition->isMultiple() || $definition->getDataType() == 'list' || $definition instanceof ListInputDefinition)) {
      if (!is_array($argument) && !empty($argument)) {
        $argument = [$argument];
      }

      if ($definition->isMultiple() || $definition instanceof ListInputDefinition) {
        foreach ($argument as $key => $item) {
          $argument[$key] = $this->upcastArgument($item, $definition->getDataDefinition()->getItemDefinition());
        }
      }
    }
    elseif ($definition instanceof MapInputDefinition) {
      foreach ($definition->getPropertyDefinitions() as $property_name => $property_definition) {
        if (isset($argument[$property_name])) {
          $argument[$property_name] = $this->upcastArgument($argument[$property_name], $property_definition);
        }
      }
    }
    else {
      $argument = $this->replaceHandleTokenWithValue($argument);
      if ($definition->getDataType() == 'boolean') {
        $argument = filter_var($argument, FILTER_VALIDATE_BOOLEAN);
      }
    }

    return $argument;
  }

  /**
   * Loops through values and turns entities into handle tokens.
   */
  protected function downcastEntityValues(array $values): array {
    foreach ($values as $key => $value) {
      if (is_array($value)) {
        $values[$key] = $this->downcastEntityValues($value);
        continue;
      }
      if ($value instanceof ContentEntityInterface) {
        $values[$key] = $this->createHandleTokenForEntity($value);
      }
    }
    return $values;
  }

  /**
   * Creates a handle and stores the entity in temporary storage.
   */
  protected function createHandleTokenForEntity(ContentEntityInterface $entity): string {
    $tempstore = $this->tempStoreFactory->get('ai_tool_artifacts');

    if (!isset($entity->ai_hash)) {
      $hash = substr(md5(serialize($entity)), 0, 6);
      // @phpstan-ignore property.notFound
      $entity->ai_hash = $hash;
    }

    $artifact_key = "{{entity:{$entity->ai_hash}}}";
    $output = "Entity object handle token: {$artifact_key}. Entity metadata: "
      . json_encode($this->getEntityMetadata($entity));

    $storage_key = str_replace(['{{', '}}'], ['artifact__', ''], $artifact_key);
    $tempstore->delete($storage_key);
    $tempstore->set($storage_key, $entity);

    return $output;
  }

  /**
   * Gets entity metadata for storage with artifact.
   */
  protected function getEntityMetadata(ContentEntityInterface $entity): array {
    return [
      'entity_type' => $entity->getEntityTypeId(),
      'bundle' => $entity->bundle(),
      'id' => $entity->isNew() ? 'new' : $entity->id(),
      'langcode' => $entity->language()->getId(),
      'revision_id' => !$entity->isNew() ? $entity->getRevisionId() : NULL,
    ];
  }

  /**
   * Replaces valid handle with value from tempstore.
   */
  protected function replaceHandleTokenWithValue(mixed $value): mixed {
    if (is_string($value) && str_starts_with($value, '{{') && str_ends_with($value, '}}')) {
      if (preg_match('/{{(.*?)}}/', $value, $matches)) {
        $artifact_id = trim($matches[1]);
        $tempstore = $this->tempStoreFactory->get('ai_tool_artifacts');
        $stored_value = $tempstore->get('artifact__' . $artifact_id);
        if ($stored_value !== NULL) {
          return $stored_value;
        }
      }
    }
    return $value;
  }

}
