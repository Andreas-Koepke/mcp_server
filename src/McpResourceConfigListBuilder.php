<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\mcp_server\Entity\McpResourceConfig;
use Drupal\mcp_server\Plugin\ResourceTemplateManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a listing of MCP Resource Configurations.
 */
final class McpResourceConfigListBuilder extends ConfigEntityListBuilder {

  /**
   * Constructs a McpResourceConfigListBuilder.
   */
  public function __construct(
    EntityTypeInterface $entity_type,
    EntityStorageInterface $storage,
    private readonly ResourceTemplateManager $resourceTemplateManager,
    ModuleHandlerInterface $moduleHandler,
  ) {
    parent::__construct($entity_type, $storage);
    $this->moduleHandler = $moduleHandler;
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(
    ContainerInterface $container,
    EntityTypeInterface $entity_type,
  ): static {
    return new static(
      $entity_type,
      $container->get('entity_type.manager')->getStorage($entity_type->id()),
      $container->get('plugin.manager.mcp_resource_template'),
      $container->get('module_handler'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    return [
      'label' => $this->t('Label'),
      'resource_type' => $this->t('Resource Type'),
      'dependencies' => $this->t('Dependencies'),
      'status' => $this->t('Status'),
    ] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    assert($entity instanceof McpResourceConfig);

    $dependencies = $entity->getModuleDependencies();
    $unmet_dependencies = array_filter(
      $dependencies,
      fn($module) => !$this->moduleHandler->moduleExists($module)
    );

    $dependency_status = '';
    if (!empty($unmet_dependencies)) {
      $dependency_status = ' ⚠️ ' . $this->t('Missing: @modules', [
        '@modules' => implode(', ', $unmet_dependencies),
      ]);
    }

    return [
      'label' => $entity->label(),
      'resource_type' => $entity->getResourceTemplateId(),
      'dependencies' => empty($dependencies) ? $this->t('None') : implode(', ', $dependencies) . $dependency_status,
      'status' => $entity->status() ? $this->t('Enabled') : $this->t('Disabled'),
    ] + parent::buildRow($entity);
  }

}
