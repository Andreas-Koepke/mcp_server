<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Entity;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines the MCP Resource Configuration entity.
 *
 * Configuration entity for managing MCP resource template instances.
 */
#[ConfigEntityType(
  id: 'mcp_resource_config',
  label: new TranslatableMarkup('MCP Resource Configuration'),
  label_collection: new TranslatableMarkup('MCP Resource Configurations'),
  label_singular: new TranslatableMarkup('MCP resource configuration'),
  label_plural: new TranslatableMarkup('MCP resource configurations'),
  label_count: [
    'singular' => '@count MCP resource configuration',
    'plural' => '@count MCP resource configurations',
  ],
  handlers: [
    'list_builder' => 'Drupal\mcp_server\McpResourceConfigListBuilder',
    'form' => [
      'add' => 'Drupal\mcp_server\Form\McpResourceConfigForm',
      'edit' => 'Drupal\mcp_server\Form\McpResourceConfigForm',
      'delete' => 'Drupal\Core\Entity\EntityDeleteForm',
    ],
  ],
  config_prefix: 'resource',
  admin_permission: 'administer mcp server',
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'status' => 'status',
  ],
  config_export: [
    'id',
    'label',
    'resource_template_id',
    'description',
    'module_dependencies',
  ],
  links: [
    'add-form' => '/admin/config/services/mcp-server/resources/add',
    'edit-form' => '/admin/config/services/mcp-server/resources/{mcp_resource_config}/edit',
    'delete-form' => '/admin/config/services/mcp-server/resources/{mcp_resource_config}/delete',
    'collection' => '/admin/config/services/mcp-server/resources',
  ],
)]
final class McpResourceConfig extends ConfigEntityBase {

  /**
   * The machine name (ID) of this resource configuration.
   */
  protected string $id = '';

  /**
   * The human-readable label.
   */
  protected string $label = '';

  /**
   * The resource template plugin ID.
   */
  protected string $resource_template_id = '';

  /**
   * Optional description from the plugin.
   */
  protected ?string $description = NULL;

  /**
   * Module dependencies required by this resource template.
   *
   * @var array<int, string>
   */
  protected array $module_dependencies = [];

  /**
   * Gets the resource template plugin ID.
   */
  public function getResourceTemplateId(): string {
    return $this->resource_template_id;
  }

  /**
   * Gets the description.
   */
  public function getDescription(): ?string {
    return $this->description;
  }

  /**
   * Gets the module dependencies.
   *
   * @return array<int, string>
   *   Array of module machine names.
   */
  public function getModuleDependencies(): array {
    return $this->module_dependencies;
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

    if (empty($this->resource_template_id)) {
      throw new \InvalidArgumentException('The resource_template_id field is required.');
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
