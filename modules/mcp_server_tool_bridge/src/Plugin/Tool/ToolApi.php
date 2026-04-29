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
use Drupal\tool\Tool\ToolInterface;
use Drupal\tool\Tool\ToolManager;
use Drupal\tool\TypedData\InputDefinitionInterface;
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
   *
   * Overrides the base implementation to hydrate configEntity from the
   * derivative definition key injected by McpToolConfigDeriver.
   */
  public function getRegistration(): ToolRegistration {
    $registration = parent::getRegistration();
    $config_id = $this->pluginDefinition['mcp_tool_config_id'] ?? NULL;
    if ($config_id === NULL) {
      return $registration;
    }
    $entity = $this->entityTypeManager
      ->getStorage('mcp_tool_config')
      ->load($config_id);
    return new ToolRegistration(
      mcpName: $registration->mcpName,
      description: $registration->description,
      inputSchema: $registration->inputSchema,
      pluginId: $registration->pluginId,
      title: $registration->title,
      configEntity: $entity instanceof McpToolConfig ? $entity : NULL,
      outputSchema: $registration->outputSchema,
      annotations: $registration->annotations,
    );
  }

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    $tool_id = $this->pluginDefinition['tool_id'] ?? NULL;
    if ($tool_id === NULL) {
      return [
        'success' => FALSE,
        'message' => 'ToolApi derivative is missing its tool_id definition; the deriver must populate it.',
        'data' => [],
      ];
    }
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
   * Replace triple-underscore encoding for historical IDs stored with that
   * separator before the wire-format change.
   */
  private function resolveToolApiId(string $tool_id): string {
    return str_replace('___', ':', $tool_id);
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

    static $hashCache = NULL;
    if ($hashCache === NULL) {
      $hashCache = new \WeakMap();
    }
    if (!isset($hashCache[$entity])) {
      $hashCache[$entity] = substr(md5(serialize($entity)), 0, 6);
    }
    $hash = $hashCache[$entity];
    $artifact_key = "{{entity:{$hash}}}";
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
