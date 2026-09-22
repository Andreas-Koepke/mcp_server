<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Entity;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Config\Entity\ConfigEntityStorage;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\ArgumentCompletionProviderManager;

/**
 * Defines the MCP Prompt Configuration entity.
 *
 * This configuration entity stores MCP prompt metadata including name, title,
 * description, arguments, and role/content messages.
 *
 * @ConfigEntityType(
 *   id = "mcp_prompt_config",
 *   label = @Translation("MCP Prompt Configuration"),
 *   label_collection = @Translation("MCP Prompt Configurations"),
 *   label_singular = @Translation("MCP prompt configuration"),
 *   label_plural = @Translation("MCP prompt configurations"),
 *   label_count = @PluralTranslation(
 *     singular = "@count MCP prompt configuration",
 *     plural = "@count MCP prompt configurations",
 *   ),
 *   config_prefix = "mcp_prompt_config",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "status" = "status",
 *   },
 *   handlers = {
 *     "storage" = "Drupal\Core\Config\Entity\ConfigEntityStorage",
 *     "form" = {
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm",
 *     },
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "title",
 *     "description",
 *     "arguments",
 *     "messages",
 *     "status",
 *   },
 * )
 */
#[ConfigEntityType(
  id: 'mcp_prompt_config',
  label: new TranslatableMarkup('MCP Prompt Configuration'),
  label_collection: new TranslatableMarkup('MCP Prompt Configurations'),
  label_singular: new TranslatableMarkup('MCP prompt configuration'),
  label_plural: new TranslatableMarkup('MCP prompt configurations'),
  config_prefix: 'mcp_prompt_config',
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'status' => 'status',
  ],
  handlers: [
    'storage' => ConfigEntityStorage::class,
    'form' => [
      'delete' => EntityDeleteForm::class,
    ],
  ],
  label_count: [
    'singular' => '@count MCP prompt configuration',
    'plural' => '@count MCP prompt configurations',
  ],
  config_export: [
    'id',
    'label',
    'title',
    'description',
    'arguments',
    'messages',
    'status',
  ],
)]
final class McpPromptConfig extends ConfigEntityBase {

  /**
   * The prompt title (optional).
   */
  protected ?string $title = NULL;

  /**
   * The prompt description (optional).
   */
  protected ?string $description = NULL;

  /**
   * Array of argument definitions.
   *
   * Each argument has: label (string), machine_name (string),
   * description (string), required (bool), completion_providers (array,
   * optional).
   *
   * Completion providers structure:
   * - plugin_id (string): The completion provider plugin ID
   * - configuration (array, optional): Plugin-specific configuration
   *
   * @var array<int, array{
   *   label: string,
   *   machine_name: string,
   *   description: string,
   *   required: bool,
   *   completion_providers?: array<int, array{
   *     plugin_id: string,
   *     configuration?: array
   *   }>
   * }>
   */
  protected array $arguments = [];

  /**
   * Array of message objects with role and typed content items.
   *
   * Each message has role ('user' or 'assistant') and one or more content
   * items. The handler expands each item into one MCP PromptMessage.
   *
   * Content types:
   * - text: {type: 'text', text: 'content'}
   * - image: {type: 'image', data: 'base64...', mimeType: 'image/png'}
   * - audio: {type: 'audio', data: 'base64...', mimeType: 'audio/wav'}
   * - resource: {type: 'resource', resource: {uri: '...', mimeType: '...',
   *   text: '...'}}.
   *
   * @var array<int, array{role: string, content: array<int, array<string, mixed>>}>
   */
  protected array $messages = [];

  /**
   * Gets the prompt title.
   */
  public function getTitle(): ?string {
    return $this->title;
  }

  /**
   * Gets the prompt description.
   */
  public function getDescription(): ?string {
    return $this->description;
  }

  /**
   * Gets the argument definitions.
   *
   * @return array<int, array{
   *   label: string,
   *   machine_name: string,
   *   description: string,
   *   required: bool,
   *   completion_providers?: array<int, array{
   *     plugin_id: string,
   *     configuration?: array<string, mixed>
   *   }>
   *   }>
   *   Array of argument definitions.
   */
  public function getArguments(): array {
    return $this->arguments;
  }

  /**
   * Gets the message objects.
   *
   * @return array<int, array{role: string, content: array<int, array<string, mixed>>}>
   *   Array of messages with role and content.
   */
  public function getMessages(): array {
    return $this->messages;
  }

  /**
   * Gets completion providers for a specific argument.
   *
   * @param string $argument_name
   *   The argument machine name.
   *
   * @return array
   *   Array of completion provider configurations.
   */
  public function getArgumentCompletionProviders(string $argument_name): array {
    foreach ($this->arguments as $argument) {
      if ($argument['machine_name'] === $argument_name) {
        return $argument['completion_providers'] ?? [];
      }
    }
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);

    if (empty($this->id())) {
      throw new \InvalidArgumentException('The id field is required.');
    }

    if (empty($this->label())) {
      throw new \InvalidArgumentException('The label field is required.');
    }

    $this->validateArguments();
    $this->validateMessages();
  }

  /**
   * Validates argument definitions.
   *
   * @throws \InvalidArgumentException
   *   When argument structure is invalid.
   */
  private function validateArguments(): void {
    foreach ($this->arguments as $index => $argument) {
      // PHPDoc guarantees array type, check for required structure.
      if (empty($argument['machine_name'])) {
        throw new \InvalidArgumentException(sprintf(
          'Argument at index %d must have a valid machine_name.',
          $index
        ));
      }

      // Validate completion providers if present.
      if (isset($argument['completion_providers'])) {
        $this->validateCompletionProviders($argument, $index);
      }
    }
  }

  /**
   * Validates completion provider configuration for an argument.
   *
   * @param array $argument
   *   The argument configuration.
   * @param int $index
   *   The argument index for error reporting.
   *
   * @throws \InvalidArgumentException
   *   When completion provider structure is invalid.
   */
  private function validateCompletionProviders(array $argument, int $index): void {
    if (!is_array($argument['completion_providers'])) {
      throw new \InvalidArgumentException(
        sprintf('Argument "%s" completion_providers must be an array.', $argument['machine_name'])
      );
    }

    $plugin_manager = $this->getCompletionProviderManager();
    $available_plugins = array_keys($plugin_manager->getDefinitions());

    foreach ($argument['completion_providers'] as $provider_index => $provider) {
      // Validate plugin_id exists.
      if (empty($provider['plugin_id']) || !is_string($provider['plugin_id'])) {
        throw new \InvalidArgumentException(
          sprintf('Argument "%s" completion provider at index %d must have a valid plugin_id.',
            $argument['machine_name'], $provider_index)
        );
      }

      // Validate plugin exists.
      if (!in_array($provider['plugin_id'], $available_plugins, TRUE)) {
        throw new \InvalidArgumentException(
          sprintf('Argument "%s" references unknown completion provider plugin "%s".',
            $argument['machine_name'], $provider['plugin_id'])
        );
      }

      // Validate configuration is array if present.
      if (isset($provider['configuration']) && !is_array($provider['configuration'])) {
        throw new \InvalidArgumentException(
          sprintf('Argument "%s" completion provider configuration must be an array.',
            $argument['machine_name'])
        );
      }
    }
  }

  /**
   * Gets the completion provider plugin manager.
   *
   * @return \Drupal\mcp_server\Plugin\ArgumentCompletionProviderManager
   *   The plugin manager.
   */
  private function getCompletionProviderManager(): ArgumentCompletionProviderManager {
    return \Drupal::service('plugin.manager.mcp_server.argument_completion_provider');
  }

  /**
   * Validates message structure and content.
   *
   * @throws \InvalidArgumentException
   *   When message structure or content is invalid.
   */
  private function validateMessages(): void {
    foreach ($this->messages as $index => $message) {
      // PHPDoc guarantees array type, validate role value.
      if (!in_array($message['role'], ['user', 'assistant'], TRUE)) {
        throw new \InvalidArgumentException(sprintf(
          'Message at index %d must have role "user" or "assistant".',
          $index
        ));
      }

      $this->validateMessageContent($message['content'], $index);
    }
  }

  /**
   * Validates one message's content items.
   *
   * @param array $content_items
   *   The content item list to validate.
   * @param int $message_index
   *   The message index for error reporting.
   *
   * @throws \InvalidArgumentException
   *   When content structure is invalid.
   */
  private function validateMessageContent(array $content_items, int $message_index): void {
    if (!array_is_list($content_items) || $content_items === []) {
      throw new \InvalidArgumentException(sprintf(
        'Message %d content must contain typed content items.',
        $message_index
      ));
    }

    foreach ($content_items as $content_item) {
      if (!is_array($content_item)) {
        throw new \InvalidArgumentException(sprintf(
          'Message %d content items must be arrays.',
          $message_index
        ));
      }
      $this->validateContentItem($content_item, $message_index);
    }
  }

  /**
   * Validates one typed content item.
   *
   * @param array $content_item
   *   The content item to validate.
   * @param int $message_index
   *   The message index for error reporting.
   *
   * @throws \InvalidArgumentException
   *   When content item structure is invalid.
   */
  private function validateContentItem(array $content_item, int $message_index): void {
    if (empty($content_item['type']) || !is_string($content_item['type'])) {
      throw new \InvalidArgumentException(sprintf(
        'Message %d content item must have a type.',
        $message_index
      ));
    }

    match ($content_item['type']) {
      'text' => $this->validateTextContent($content_item, $message_index),
      'image' => $this->validateImageContent($content_item, $message_index),
      'audio' => $this->validateAudioContent($content_item, $message_index),
      'resource' => $this->validateResourceContent($content_item, $message_index),
      default => throw new \InvalidArgumentException(sprintf(
        'Message %d content has invalid type "%s".',
        $message_index,
        $content_item['type']
      )),
    };
  }

  /**
   * Validates text content structure.
   *
   * @param array $item
   *   The content item.
   * @param int $message_index
   *   The message index.
   *
   * @throws \InvalidArgumentException
   *   When structure is invalid.
   */
  private function validateTextContent(array $item, int $message_index): void {
    if (!isset($item['text']) || !is_string($item['text'])) {
      throw new \InvalidArgumentException(sprintf(
        'Text content in message %d must have a text field.',
        $message_index
      ));
    }
  }

  /**
   * Validates image content structure.
   *
   * @param array $item
   *   The content item.
   * @param int $message_index
   *   The message index.
   *
   * @throws \InvalidArgumentException
   *   When structure is invalid.
   */
  private function validateImageContent(array $item, int $message_index): void {
    if (!isset($item['data']) || !is_string($item['data'])) {
      throw new \InvalidArgumentException(sprintf(
        'Image content in message %d must have a data field.',
        $message_index
      ));
    }

    if (!isset($item['mimeType']) || !is_string($item['mimeType'])) {
      throw new \InvalidArgumentException(sprintf(
        'Image content in message %d must have a mimeType field.',
        $message_index
      ));
    }

    if (!str_starts_with($item['mimeType'], 'image/')) {
      throw new \InvalidArgumentException(sprintf(
        'Image content in message %d has invalid mimeType "%s".',
        $message_index,
        $item['mimeType']
      ));
    }
  }

  /**
   * Validates audio content structure.
   *
   * @param array $item
   *   The content item.
   * @param int $message_index
   *   The message index.
   *
   * @throws \InvalidArgumentException
   *   When structure is invalid.
   */
  private function validateAudioContent(array $item, int $message_index): void {
    if (!isset($item['data']) || !is_string($item['data'])) {
      throw new \InvalidArgumentException(sprintf(
        'Audio content in message %d must have a data field.',
        $message_index
      ));
    }

    if (!isset($item['mimeType']) || !is_string($item['mimeType'])) {
      throw new \InvalidArgumentException(sprintf(
        'Audio content in message %d must have a mimeType field.',
        $message_index
      ));
    }

    if (!str_starts_with($item['mimeType'], 'audio/')) {
      throw new \InvalidArgumentException(sprintf(
        'Audio content in message %d has invalid mimeType "%s".',
        $message_index,
        $item['mimeType']
      ));
    }
  }

  /**
   * Validates resource content structure.
   *
   * @param array $item
   *   The content item.
   * @param int $message_index
   *   The message index.
   *
   * @throws \InvalidArgumentException
   *   When structure is invalid.
   */
  private function validateResourceContent(array $item, int $message_index): void {
    if (!isset($item['resource']) || !is_array($item['resource'])) {
      throw new \InvalidArgumentException(sprintf(
        'Resource content in message %d must have a resource object.',
        $message_index
      ));
    }

    $resource = $item['resource'];

    if (!isset($resource['uri']) || !is_string($resource['uri'])) {
      throw new \InvalidArgumentException(sprintf(
        'Resource content in message %d must have a uri field.',
        $message_index
      ));
    }

    if (isset($resource['mimeType']) && !is_string($resource['mimeType'])) {
      throw new \InvalidArgumentException(sprintf(
        'Resource content in message %d has invalid mimeType.',
        $message_index
      ));
    }

    if (isset($resource['text']) && !is_string($resource['text'])) {
      throw new \InvalidArgumentException(sprintf(
        'Resource content in message %d has invalid text.',
        $message_index
      ));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(EntityStorageInterface $storage, $update = TRUE): void {
    parent::postSave($storage, $update);
    Cache::invalidateTags(['mcp_server:discovery']);
  }

  /**
   * {@inheritdoc}
   */
  public static function postDelete(EntityStorageInterface $storage, array $entities): void {
    parent::postDelete($storage, $entities);
    Cache::invalidateTags(['mcp_server:discovery']);
  }

}
