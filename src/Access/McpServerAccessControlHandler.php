<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Entity\McpServer;

/**
 * Access control for MCP server entities.
 *
 * Delegates to the admin permission, except that the default server can
 * never be deleted through the UI: that would orphan the base path.
 * Promote another server to default first. Config sync is not subject to
 * entity access and can still remove it deliberately.
 */
final class McpServerAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResultInterface {
    if ($operation === 'delete'
      && $entity instanceof McpServer
      && $entity->isDefaultServer()
    ) {
      return AccessResult::forbidden('The default MCP server cannot be deleted; mark another server as default first.')
        ->addCacheableDependency($entity);
    }
    return parent::checkAccess($entity, $operation, $account);
  }

}
