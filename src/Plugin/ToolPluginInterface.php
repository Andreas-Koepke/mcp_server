<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Mcp\Server\Handler\RuntimeToolHandlerInterface;

/**
 * Interface for Tool plugins.
 *
 * Tool plugins expose functionality through the MCP protocol, allowing
 * AI clients to execute operations on the Drupal site.
 */
interface ToolPluginInterface extends PluginInspectionInterface, RuntimeToolHandlerInterface {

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
   * Returns the single tool registration for this plugin/derivative.
   *
   * Reads metadata from the resolved plugin definition (populated by
   * the #[Tool] attribute for static plugins, by the deriver for
   * dynamic plugins). The MCP wire name is the encoded plugin ID
   * returned by getPluginId().
   *
   * @return \Drupal\mcp_server\Plugin\ToolRegistration
   *   The tool registration DTO.
   */
  public function getRegistration(): ToolRegistration;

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
