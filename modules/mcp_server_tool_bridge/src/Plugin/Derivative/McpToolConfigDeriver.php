<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Plugin\Derivative;

use Drupal\Component\Plugin\Derivative\DeriverBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\Discovery\ContainerDeriverInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Emits one ToolApi plugin derivative per enabled McpToolConfig entity.
 */
final class McpToolConfigDeriver extends DeriverBase implements ContainerDeriverInterface {

  /**
   * Constructs an McpToolConfigDeriver.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, $base_plugin_id): static {
    return new static(
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getDerivativeDefinitions($base_plugin_definition): array {
    $this->derivatives = [];

    $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    $configs = $storage->loadMultiple();

    foreach ($configs as $config) {
      if (!$config->status()) {
        continue;
      }

      $id = $config->id();
      $this->derivatives[$id] = [
        'mcp_tool_name' => $config->label(),
        'tool_id' => $config->getToolId(),
        'description' => $config->getDescription(),
      ] + $base_plugin_definition;
    }

    return $this->derivatives;
  }

}
