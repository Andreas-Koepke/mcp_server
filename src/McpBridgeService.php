<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Exception\AuthenticationRequiredException;

/**
 * Bridge service integrating Tool API with MCP tool configurations.
 *
 * This service provides a unified interface for managing MCP tools by
 * combining Tool API discovery with configuration entity overrides.
 */
final class McpBridgeService {

  /**
   * Constructs an McpBridgeService.
   *
   * @param \Drupal\mcp_server\ToolApiDiscovery $toolApiDiscovery
   *   The Tool API discovery service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger channel.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user service.
   */
  public function __construct(
    private readonly ToolApiDiscovery $toolApiDiscovery,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly LoggerChannelInterface $logger,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * Gets all enabled MCP tools.
   *
   * Returns tools that have configuration entities marked as enabled.
   * If no configuration exists for a tool, it's considered disabled.
   *
   * @return array<string, array>
   *   Array of enabled MCP tools keyed by MCP tool name. Each tool contains:
   *   - id: string - The MCP tool name
   *   - label: string - Human-readable label
   *   - description: string - Tool description
   *   - tool_id: string - Original Tool API plugin ID
   *   - inputSchema: array - JSON Schema for parameters
   *   - destructive: bool - Whether the tool is destructive
   */
  public function getEnabledTools(): array {
    try {
      $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
      $configs = $storage->loadMultiple();
      $enabled_tools = [];

      foreach ($configs as $config) {
        if (!$config instanceof McpToolConfig) {
          continue;
        }

        if (!$config->status()) {
          continue;
        }

        $tool_id = $config->getToolId();
        $tool_definition = $this->toolApiDiscovery->getToolDefinition($tool_id);

        if ($tool_definition === NULL) {
          $this->logger->warning(
            'Tool @tool_id referenced in config @config_id not found',
            [
              '@tool_id' => $tool_id,
              '@config_id' => $config->id(),
            ]
          );
          continue;
        }

        // Apply configuration overrides.
        $mcp_name = $config->getMcpName();
        $enabled_tools[$mcp_name] = [
          'id' => $mcp_name,
          'label' => $config->label(),
          'description' => $config->getDescription() ?? $tool_definition['description'],
          'tool_id' => $tool_id,
          'inputSchema' => $tool_definition['inputSchema'],
          'destructive' => $tool_definition['destructive'],
        ];
      }

      return $enabled_tools;
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to retrieve enabled MCP tools: @message',
        ['@message' => $e->getMessage()]
      );
      return [];
    }
  }

  /**
   * Gets a specific MCP tool by its MCP name.
   *
   * @param string $mcpName
   *   The MCP tool name.
   *
   * @return array|null
   *   Tool definition array with applied configuration overrides, or NULL
   *   if the tool is not found or disabled.
   */
  public function getMcpTool(string $mcpName): ?array {
    try {
      $storage = $this->entityTypeManager->getStorage('mcp_tool_config');

      // Find the config by MCP name.
      $query = $storage->getQuery()
        ->condition('status', TRUE)
        ->accessCheck(FALSE);

      $config_ids = $query->execute();
      $configs = $storage->loadMultiple($config_ids);

      foreach ($configs as $config) {
        if (!$config instanceof McpToolConfig) {
          continue;
        }

        if ($config->getMcpName() === $mcpName) {
          $tool_id = $config->getToolId();
          $tool_definition = $this->toolApiDiscovery->getToolDefinition(
            $tool_id
          );

          if ($tool_definition === NULL) {
            $this->logger->warning(
              'Tool @tool_id not found for MCP name @mcp_name',
              [
                '@tool_id' => $tool_id,
                '@mcp_name' => $mcpName,
              ]
            );
            return NULL;
          }

          // Apply configuration overrides.
          return [
            'id' => $mcpName,
            'label' => $config->label(),
            'description' => $config->getDescription() ?? $tool_definition['description'],
            'tool_id' => $tool_id,
            'inputSchema' => $tool_definition['inputSchema'],
            'destructive' => $tool_definition['destructive'],
          ];
        }
      }

      return NULL;
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to retrieve MCP tool @mcp_name: @message',
        [
          '@mcp_name' => $mcpName,
          '@message' => $e->getMessage(),
        ]
      );
      return NULL;
    }
  }

  /**
   * Executes an MCP tool by its MCP name.
   *
   * @param string $mcpName
   *   The MCP tool name.
   * @param array $parameters
   *   Tool parameters keyed by input name.
   *
   * @return mixed
   *   Tool execution result.
   *
   * @throws \RuntimeException
   *   If the tool is not found, disabled, or execution fails.
   * @throws \Drupal\mcp_server\Exception\AuthenticationRequiredException
   *   If authentication is required but user is anonymous.
   */
  public function executeMcpTool(string $mcpName, array $parameters): mixed {
    // Load tool configuration to check authentication requirements.
    $tool_config = $this->loadToolConfigByMcpName($mcpName);

    if ($tool_config === NULL) {
      throw new \RuntimeException(
        "MCP tool '$mcpName' not found or is disabled"
      );
    }

    // Fast path: if authentication is disabled, skip all checks.
    if ($tool_config->getAuthenticationMode() === 'disabled') {
      return $this->executeToolById($tool_config->getToolId(), $parameters);
    }

    // Check authentication requirement.
    if ($tool_config->isAuthenticationRequired() && $this->currentUser->isAnonymous()) {
      throw new AuthenticationRequiredException(
        $mcpName,
        $tool_config->getAuthenticationMode()
      );
    }

    // Proceed with tool execution for authenticated users or optional mode.
    return $this->executeToolById($tool_config->getToolId(), $parameters);
  }

  /**
   * Loads a tool configuration by its MCP name.
   *
   * @param string $mcpName
   *   The MCP tool name.
   *
   * @return \Drupal\mcp_server\Entity\McpToolConfig|null
   *   The tool configuration entity, or NULL if not found or disabled.
   */
  private function loadToolConfigByMcpName(string $mcpName): ?McpToolConfig {
    try {
      $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
      $query = $storage->getQuery()
        ->condition('status', TRUE)
        ->accessCheck(FALSE);

      $config_ids = $query->execute();
      $configs = $storage->loadMultiple($config_ids);

      foreach ($configs as $config) {
        if (!$config instanceof McpToolConfig) {
          continue;
        }

        if ($config->getMcpName() === $mcpName) {
          return $config;
        }
      }

      return NULL;
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to load tool config for @mcp_name: @message',
        [
          '@mcp_name' => $mcpName,
          '@message' => $e->getMessage(),
        ]
      );
      return NULL;
    }
  }

  /**
   * Executes a Tool API tool by its ID.
   *
   * @param string $toolId
   *   The Tool API tool ID.
   * @param array $parameters
   *   Tool parameters keyed by input name.
   *
   * @return mixed
   *   Tool execution result.
   *
   * @throws \RuntimeException
   *   If tool execution fails.
   */
  private function executeToolById(string $toolId, array $parameters): mixed {
    try {
      return $this->toolApiDiscovery->executeTool($toolId, $parameters);
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to execute tool @tool_id: @message',
        [
          '@tool_id' => $toolId,
          '@message' => $e->getMessage(),
        ]
      );
      throw new \RuntimeException(
        "Failed to execute tool '$toolId': {$e->getMessage()}",
        0,
        $e
      );
    }
  }

  /**
   * Gets all available Tool API tools for configuration.
   *
   * This returns all tools discovered by the Tool API, regardless of whether
   * they have MCP configuration entities. Useful for admin UI to show
   * available tools that can be configured.
   *
   * @return array<string, array>
   *   Array of all available Tool API tools keyed by tool ID.
   */
  public function getAvailableToolApiTools(): array {
    return $this->toolApiDiscovery->getAvailableTools();
  }

  /**
   * Checks if an MCP tool is enabled.
   *
   * @param string $mcpName
   *   The MCP tool name.
   *
   * @return bool
   *   TRUE if the tool is enabled, FALSE otherwise.
   */
  public function isToolEnabled(string $mcpName): bool {
    return $this->getMcpTool($mcpName) !== NULL;
  }

  /**
   * Gets the Tool API tool ID for an MCP tool name.
   *
   * @param string $mcpName
   *   The MCP tool name.
   *
   * @return string|null
   *   The Tool API tool ID, or NULL if not found.
   */
  public function getToolApiId(string $mcpName): ?string {
    $tool = $this->getMcpTool($mcpName);
    return $tool['tool_id'] ?? NULL;
  }

}
