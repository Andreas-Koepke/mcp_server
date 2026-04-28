<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;

/**
 * Provides a listing of MCP Tool Configuration entities.
 */
final class McpToolConfigListBuilder extends ConfigEntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['wire_name'] = $this->t('MCP Wire Name');
    $header['tool_id'] = $this->t('Tool ID');
    $header['status'] = $this->t('Status');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\mcp_server_tool_bridge\Entity\McpToolConfig $entity */
    $row['wire_name'] = 'tool_api.' . $entity->id();
    $row['tool_id'] = $entity->getToolId();
    $row['status'] = $entity->status() ? $this->t('Enabled') : $this->t('Disabled');
    return $row + parent::buildRow($entity);
  }

}
