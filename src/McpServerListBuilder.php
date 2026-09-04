<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Url;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Lists MCP server entities with their resolved endpoint paths.
 */
final class McpServerListBuilder extends ConfigEntityListBuilder {

  /**
   * The MCP base path (the mcp_server.base_path container parameter).
   */
  private string $basePath = '/mcp';

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type): static {
    $instance = parent::createInstance($container, $entity_type);
    $base_path = $container->getParameter('mcp_server.base_path');
    if (is_string($base_path) && $base_path !== '') {
      $instance->basePath = $base_path;
    }
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    return [
      'label' => $this->t('Label'),
      'endpoint' => $this->t('Endpoint'),
      'status' => $this->t('Status'),
    ] + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    assert($entity instanceof McpServer);
    return [
      // "(default)" rides on the label, matching the appearance page's
      // "(default theme)" convention.
      'label' => $entity->isDefaultServer()
        ? $this->t('@label (default)', ['@label' => $entity->label()])
        : $entity->label(),
      'endpoint' => $entity->isDefaultServer()
        ? $this->basePath
        : $this->basePath . '/' . $entity->getPath(),
      'status' => $entity->status() ? $this->t('Enabled') : $this->t('Disabled'),
    ] + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function getDefaultOperations(EntityInterface $entity): array {
    // The parent adds Enable/Disable from the entity's enable/disable link
    // templates, pointing at the confirmation forms.
    $operations = parent::getDefaultOperations($entity);
    assert($entity instanceof McpServer);

    $operations['tools'] = [
      'title' => $this->t('Manage tools'),
      'weight' => 15,
      'url' => Url::fromRoute('entity.mcp_server.tools', [
        'mcp_server' => $entity->id(),
      ]),
    ];

    // Disabling the default server would 404 the base path; the way to
    // retire it is to promote another server, mirroring the delete
    // protection.
    if ($entity->isDefaultServer()) {
      unset($operations['disable']);
    }

    return $operations;
  }

}
