<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Mcp\Server\ClientGateway;

/**
 * Interface for Tool plugins.
 *
 * Tool plugins expose functionality through the MCP protocol, allowing
 * AI clients to execute operations on the Drupal site.
 */
interface ToolPluginInterface extends PluginInspectionInterface {

  /**
   * Returns the human-readable title.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The title of this tool plugin.
   */
  public function getTitle(): TranslatableMarkup;

  /**
   * Returns the description.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup|null
   *   The description of this tool plugin, or NULL if none.
   */
  public function getDescription(): ?TranslatableMarkup;

  /**
   * Returns array of module machine names this tool depends on.
   *
   * @return array
   *   Array of module machine names (e.g., ['jsonapi', 'node']).
   */
  public function getDependencies(): array;

  /**
   * Returns all tools provided by this plugin.
   *
   * @return array
   *   Array of tool definitions. Each tool is an array with keys:
   *   - id: string - Tool ID within plugin
   *   - name: string - MCP tool name
   *   - description: string - Tool description
   *   - inputSchema: array - JSON Schema for input parameters
   *   - outputSchema: array|null - JSON Schema for output (optional)
   *   - destructive: bool - Whether tool modifies data destructively
   *   - readOnly: bool - Whether tool only reads data
   *   - idempotent: bool - Whether repeated calls have no additional effect
   *   - openWorld: bool - Whether tool interacts with external entities
   */
  public function getTools(): array;

  /**
   * Returns structured registrations for all tools in this plugin.
   *
   * Each registration is a self-contained descriptor that the MCP
   * server uses to build the tool catalogue. Multi-tool plugins
   * yield one registration per tool.
   *
   * @return iterable<\Drupal\mcp_server\Plugin\ToolRegistration>
   *   Zero or more tool registrations.
   */
  public function getRegistrations(): iterable;

  /**
   * Executes a tool and returns the result.
   *
   * @param \Drupal\mcp_server\Plugin\ToolRegistration|null $registration
   *   The registration that triggered this call, when available.
   * @param string $toolId
   *   The tool ID within this plugin.
   * @param array $arguments
   *   The tool arguments as key-value pairs.
   * @param \Mcp\Server\ClientGateway|null $gateway
   *   Optional client gateway for tools that support callbacks.
   *
   * @return array
   *   Result array with keys:
   *   - success: bool - Whether execution succeeded
   *   - message: string - Human-readable message
   *   - data: array - Result data
   */
  public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array;

  /**
   * Checks plugin-level access.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result with cacheability metadata.
   */
  public function checkAccess(AccountInterface $account): AccessResultInterface;

  /**
   * Checks access for a specific tool.
   *
   * @param string $toolId
   *   The tool ID within this plugin.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result with cacheability metadata.
   */
  public function checkToolAccess(string $toolId, AccountInterface $account): AccessResultInterface;

  /**
   * Gets the current plugin configuration.
   *
   * @return array
   *   The plugin configuration array.
   */
  public function getConfiguration(): array;

  /**
   * Sets the plugin configuration.
   *
   * @param array $configuration
   *   The plugin configuration array.
   */
  public function setConfiguration(array $configuration): void;

  /**
   * Checks if this plugin is enabled.
   *
   * @return bool
   *   TRUE if enabled, FALSE otherwise.
   */
  public function isEnabled(): bool;

}
