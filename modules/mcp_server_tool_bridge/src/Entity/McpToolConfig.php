<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Entity;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Config\Entity\ConfigEntityStorage;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityDeleteForm;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the MCP Tool Configuration entity.
 *
 * This configuration entity maps Tool API tools to MCP tools, allowing
 * customization of how Drupal tools are exposed to MCP clients.
 */
#[ConfigEntityType(
  id: 'mcp_tool_config',
  label: new TranslatableMarkup('MCP Tool Configuration'),
  label_collection: new TranslatableMarkup('MCP Tool Configurations'),
  label_singular: new TranslatableMarkup('MCP tool configuration'),
  label_plural: new TranslatableMarkup('MCP tool configurations'),
  config_prefix: 'mcp_tool_config',
  admin_permission: 'administer mcp tool configurations',
  entity_keys: [
    'id' => 'id',
    'label' => 'mcp_tool_name',
    'status' => 'status',
  ],
  handlers: [
    'storage' => ConfigEntityStorage::class,
    'list_builder' => 'Drupal\mcp_server_tool_bridge\McpToolConfigListBuilder',
    'form' => [
      'add' => 'Drupal\mcp_server_tool_bridge\Form\McpToolConfigForm',
      'edit' => 'Drupal\mcp_server_tool_bridge\Form\McpToolConfigForm',
      'delete' => EntityDeleteForm::class,
    ],
  ],
  links: [
    'add-form' => '/admin/config/services/mcp-server/tools/add',
    'edit-form' => '/admin/config/services/mcp-server/tools/{mcp_tool_config}/edit',
    'delete-form' => '/admin/config/services/mcp-server/tools/{mcp_tool_config}/delete',
    'collection' => '/admin/config/services/mcp-server/tools',
  ],
  label_count: [
    'singular' => '@count MCP tool configuration',
    'plural' => '@count MCP tool configurations',
  ],
  config_export: [
    'id',
    'mcp_tool_name',
    'tool_id',
    'description',
    'status',
  ],
)]
final class McpToolConfig extends ConfigEntityBase {

  /**
   * Reference to the Tool API tool ID.
   */
  protected string $tool_id = '';

  /**
   * The MCP tool name.
   */
  protected string $mcp_tool_name = '';

  /**
   * Override for the tool description.
   */
  protected ?string $description = NULL;

  /**
   * Gets the Tool API tool ID.
   *
   * @return string
   *   The tool ID from Tool API.
   */
  public function getToolId(): string {
    return $this->tool_id;
  }

  /**
   * Gets the tool description override.
   *
   * @return string|null
   *   The description override, or NULL if not set.
   */
  public function getDescription(): ?string {
    return $this->description;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);

    if (empty($this->tool_id)) {
      throw new \InvalidArgumentException('The tool_id field is required.');
    }

    if (empty($this->mcp_tool_name)) {
      throw new \InvalidArgumentException('The mcp_tool_name field is required.');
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
