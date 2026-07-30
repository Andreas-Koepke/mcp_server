<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Lists the tools added to an MCP server entity.
 *
 * The Tools tab on the server entity: shows exactly the tools the server
 * exposes, with operations to edit per-server configuration or remove a
 * tool. Adding happens via the local action pointing at
 * mcp_server.tool_add.
 */
final class McpServerToolsController extends ControllerBase {

  public function __construct(
    private readonly ToolPluginManager $toolPluginManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('plugin.manager.mcp_server.tool'),
    );
  }

  /**
   * Title callback for the Tools tab.
   */
  public function title(McpServer $mcp_server): TranslatableMarkup {
    return $this->t('Tools: @label', ['@label' => $mcp_server->label()]);
  }

  /**
   * Renders the table of tools added to the server.
   */
  public function listTools(McpServer $mcp_server): array {
    $definitions = $this->toolPluginManager->getDefinitions();

    $rows = [];
    foreach ($mcp_server->getTools() as $tool_row) {
      $plugin_id = $tool_row['id'] ?? '';
      $definition = $definitions[$plugin_id] ?? NULL;
      $configuration = $tool_row['configuration'] ?? [];
      $enabled = $configuration['enabled'] ?? TRUE;

      $route_parameters = [
        'mcp_server' => $mcp_server->id(),
        'tool_id' => $plugin_id,
      ];
      $operations = [
        'edit' => [
          'title' => $this->t('Edit'),
          'url' => Url::fromRoute('mcp_server.tool_edit', $route_parameters),
        ],
        'remove' => [
          'title' => $this->t('Remove'),
          'url' => Url::fromRoute('mcp_server.tool_remove', $route_parameters),
        ],
      ];

      if ($definition === NULL) {
        $status = $this->t('Missing plugin');
      }
      else {
        $status = $enabled ? $this->t('Enabled') : $this->t('Disabled');
      }

      $name_override = trim((string) ($configuration['name'] ?? ''));
      $description_override = trim((string) ($configuration['description'] ?? ''));
      $default_description = $definition?->description !== NULL
        ? (string) $definition->description
        : '';

      $rows[] = [
        'label' => $definition !== NULL ? (string) $definition->label : $plugin_id,
        'id' => $name_override !== '' && $name_override !== $plugin_id
          ? $this->t('@name (@id)', ['@name' => $name_override, '@id' => $plugin_id])
          : $plugin_id,
        'description' => $description_override !== ''
          ? $description_override
          : $default_description,
        'status' => $status,
        'operations' => [
          'data' => [
            '#type' => 'operations',
            '#links' => $operations,
          ],
        ],
      ];
    }

    return [
      'table' => [
        '#type' => 'table',
        '#header' => [
          $this->t('Tool'),
          $this->t('Exposed name'),
          $this->t('Description'),
          $this->t('Status'),
          $this->t('Operations'),
        ],
        '#rows' => $rows,
        '#empty' => $this->t('No tools have been added to this server yet. This server does not expose any tools to MCP clients.'),
      ],
    ];
  }

}
