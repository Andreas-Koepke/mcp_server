<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin\Tool;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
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
 */
#[Tool(
  id: 'tool_api',
  label: new TranslatableMarkup('Tool API'),
  description: new TranslatableMarkup('Provides Tool API tools through the MCP protocol.'),
  module_dependencies: ['tool'],
)]
final class ToolApi extends ToolPluginBase {

  /**
   * Constructs a ToolApi object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin
   *   instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user service.
   * @param \Drupal\tool\Tool\ToolManager $toolManager
   *   The Tool API plugin manager.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger channel.
   * @param \Drupal\Core\TempStore\PrivateTempStoreFactory $tempStoreFactory
   *   The private tempstore factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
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
      $container->get('logger.factory')->get('mcp_server'),
      $container->get('tempstore.private'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * The ToolApi plugin is always enabled because it delegates
   * per-tool enable/disable to McpToolConfig entities.
   */
  public function isEnabled(): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getTools(): array {
    $tools = [];

    try {
      $definitions = $this->toolManager->getDefinitions();

      foreach ($definitions as $plugin_id => $definition) {
        if (!$definition instanceof ToolDefinition) {
          continue;
        }

        // Replace colons with ___ for MCP compatibility.
        $tool_id = str_replace(':', '___', $plugin_id);

        $tools[] = [
          'id' => $tool_id,
          'name' => $tool_id,
          'description' => (string) $definition->getDescription(),
          'inputSchema' => $this->convertToMcpSchema($definition),
          'destructive' => $definition->isDestructive(),
          'readOnly' => FALSE,
          'idempotent' => FALSE,
          'openWorld' => TRUE,
        ];
      }
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to retrieve Tool API tools: @message', [
        '@message' => $e->getMessage(),
      ]);
    }

    return $tools;
  }

  /**
   * {@inheritdoc}
   */
  public function getRegistrations(): iterable {
    try {
      $entities = $this->entityTypeManager
        ->getStorage('mcp_tool_config')
        ->loadByProperties(['status' => TRUE]);
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to load MCP tool config entities: @message',
        ['@message' => $e->getMessage()],
      );
      return;
    }

    $definitions = $this->toolManager->getDefinitions();

    foreach ($entities as $entity) {
      assert($entity instanceof McpToolConfig);
      $tool_api_id = $this->resolveToolApiId($entity->getToolId());

      if (!isset($definitions[$tool_api_id])) {
        $this->logger->warning(
          'MCP tool config @id references missing Tool API tool @tool',
          ['@id' => $entity->id(), '@tool' => $tool_api_id],
        );
        continue;
      }

      $definition = $definitions[$tool_api_id];
      if (!$definition instanceof ToolDefinition) {
        continue;
      }

      $description = $entity->getDescription()
        ?? (string) $definition->getDescription();

      yield new ToolRegistration(
        mcpName: (string) $entity->id(),
        description: $description,
        inputSchema: $this->convertToMcpSchema($definition),
        pluginId: $this->getPluginId(),
        configEntity: $entity,
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array {
    // When a registration is available, extract the Tool API tool
    // ID from the backing config entity.
    if ($registration?->configEntity instanceof McpToolConfig) {
      $plugin_id = $this->resolveToolApiId(
        $registration->configEntity->getToolId(),
      );
    }
    else {
      // Fallback: convert tool ID back to plugin ID.
      $plugin_id = str_replace('___', ':', $toolId);
    }

    try {
      $tool = $this->toolManager->createInstance($plugin_id);

      if (!$tool instanceof ToolInterface) {
        return [
          'success' => FALSE,
          'message' => "Tool plugin $plugin_id does not implement ToolInterface.",
          'data' => [],
        ];
      }

      // Set input values with upcasting.
      foreach ($tool->getInputDefinitions() as $name => $definition) {
        if (isset($arguments[$name])) {
          $arguments[$name] = $this->upcastArgument($arguments[$name], $definition);
          $tool->setInputValue($name, $arguments[$name]);
        }
      }

      // Check access.
      if (!$tool->access()) {
        return [
          'success' => FALSE,
          'message' => 'Tool plugin access denied.',
          'data' => [],
        ];
      }

      // Execute the tool.
      $tool->execute();

      // Get result.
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

      // Add schema hint if available.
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
   * Config entities store tool IDs in the format
   * "tool_api:module___tool_name". This strips the MCP plugin
   * prefix and converts triple underscores back to colons.
   *
   * @param string $stored_id
   *   The stored tool ID from McpToolConfig::getToolId().
   *
   * @return string
   *   The Tool API plugin ID (e.g. "module:tool_name").
   */
  private function resolveToolApiId(string $stored_id): string {
    $prefix = $this->getPluginId() . ':';
    if (str_starts_with($stored_id, $prefix)) {
      $stored_id = substr($stored_id, strlen($prefix));
    }
    return str_replace('___', ':', $stored_id);
  }

  /**
   * Converts Tool API schema to MCP parameter schema.
   *
   * @param \Drupal\tool\Tool\ToolDefinition $definition
   *   Tool API tool definition.
   *
   * @return array
   *   MCP-compatible parameter schema in JSON Schema format.
   */
  protected function convertToMcpSchema(ToolDefinition $definition): array {
    return $this->convertToMcpSchemaFromDefinitions($definition->getInputDefinitions());
  }

  /**
   * Converts input definitions to MCP schema.
   *
   * @param array $input_definitions
   *   Array of input definitions.
   *
   * @return array
   *   MCP-compatible parameter schema in JSON Schema format.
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
   *
   * @param \Drupal\tool\TypedData\InputDefinitionInterface $definition
   *   The input definition.
   *
   * @return array
   *   JSON Schema property definition.
   */
  protected function convertInputDefinitionToSchema(InputDefinitionInterface $definition): array {
    $data_type = $definition->getDataType();
    $schema = [];

    // Map Drupal typed data types to JSON Schema types.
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

    // Handle entity reference types.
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
      // Default to string for unknown types.
      $schema['type'] = 'string';
      $this->logger->warning('Unknown data type @type mapped to string', ['@type' => $data_type]);
    }

    // Add description if available.
    $description = $definition->getDescription();
    if ($description) {
      $existing = $schema['description'] ?? '';
      $schema['description'] = $existing ? $existing . ' ' . (string) $description : (string) $description;
    }

    // Add constraints as additional schema properties.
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
   *
   * @param array $schema
   *   The schema array to modify.
   * @param array|object $constraint
   *   The constraint configuration.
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
   *
   * @param array $schema
   *   The schema array to modify.
   * @param array|object $constraint
   *   The constraint configuration.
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
   *
   * @param array $schema
   *   The schema array to modify.
   * @param array|object $constraint
   *   The constraint configuration.
   */
  protected function addRegexConstraint(array &$schema, array|object $constraint): void {
    $pattern = is_array($constraint) ? ($constraint['pattern'] ?? NULL) : ($constraint->pattern ?? NULL);

    if ($pattern !== NULL) {
      $schema['pattern'] = $pattern;
    }
  }

  /**
   * Adds enum constraint to schema.
   *
   * @param array $schema
   *   The schema array to modify.
   * @param array|object $constraint
   *   The constraint configuration.
   */
  protected function addEnumConstraint(array &$schema, array|object $constraint): void {
    $choices = is_array($constraint) ? ($constraint['choices'] ?? NULL) : ($constraint->choices ?? NULL);

    if (is_array($choices) && !empty($choices)) {
      $schema['enum'] = array_values($choices);
    }
  }

  /**
   * Upcasts a value according to the input definition.
   *
   * @param mixed $argument
   *   The argument to potentially upcast.
   * @param mixed $definition
   *   The associated input definition.
   *
   * @return mixed
   *   The upcasted argument.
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
   *
   * @param array $values
   *   The values to process.
   *
   * @return array
   *   The processed values with entities converted to artifact tokens.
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
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   The entity to handle and store.
   *
   * @return string
   *   The entity handle with metadata.
   */
  protected function createHandleTokenForEntity(ContentEntityInterface $entity): string {
    $tempstore = $this->tempStoreFactory->get('ai_tool_artifacts');

    // Generate hash for entity.
    if (!isset($entity->ai_hash)) {
      $hash = substr(md5(serialize($entity)), 0, 6);
      // @phpstan-ignore property.notFound
      $entity->ai_hash = $hash;
    }

    $artifact_key = "{{entity:{$entity->ai_hash}}}";
    $output = "Entity object handle token: {$artifact_key}. Entity metadata: "
      . json_encode($this->getEntityMetadata($entity));

    // Store in tempstore.
    $storage_key = str_replace(['{{', '}}'], ['artifact__', ''], $artifact_key);
    $tempstore->delete($storage_key);
    $tempstore->set($storage_key, $entity);

    return $output;
  }

  /**
   * Gets entity metadata for storage with artifact.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   The entity.
   *
   * @return array
   *   The entity metadata.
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
   *
   * @param mixed $value
   *   The evaluated value.
   *
   * @return mixed
   *   The original value or the entity from tempstore.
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
