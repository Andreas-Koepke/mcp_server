<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Entity;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\EntityStorageInterface;

/**
 * Defines the MCP Tool Configuration entity.
 *
 * This configuration entity maps Tool API tools to MCP tools, allowing
 * customization of how Drupal tools are exposed to MCP clients.
 *
 * @ConfigEntityType(
 *   id = "mcp_tool_config",
 *   label = @Translation("MCP Tool Configuration"),
 *   label_collection = @Translation("MCP Tool Configurations"),
 *   label_singular = @Translation("MCP tool configuration"),
 *   label_plural = @Translation("MCP tool configurations"),
 *   label_count = @PluralTranslation(
 *     singular = "@count MCP tool configuration",
 *     plural = "@count MCP tool configurations",
 *   ),
 *   handlers = {
 *     "storage" = "Drupal\Core\Config\Entity\ConfigEntityStorage",
 *     "list_builder" = "Drupal\mcp_server\McpToolConfigListBuilder",
 *     "form" = {
 *       "add" = "Drupal\mcp_server\Form\McpToolConfigForm",
 *       "edit" = "Drupal\mcp_server\Form\McpToolConfigForm",
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm"
 *     },
 *   },
 *   config_prefix = "mcp_tool_config",
 *   admin_permission = "administer mcp tool configurations",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "status" = "status",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "tool_id",
 *     "mcp_name",
 *     "description",
 *     "status",
 *     "authentication_mode",
 *     "scopes",
 *   },
 *   links = {
 *     "canonical" = "/admin/config/services/mcp-server/tool/{mcp_tool_config}",
 *     "add-form" = "/admin/config/services/mcp-server/tool/add",
 *     "edit-form" = "/admin/config/services/mcp-server/tool/{mcp_tool_config}/edit",
 *     "delete-form" = "/admin/config/services/mcp-server/tool/{mcp_tool_config}/delete",
 *     "collection" = "/admin/config/services/mcp-server/tools",
 *   }
 * )
 */
final class McpToolConfig extends ConfigEntityBase {

  /**
   * Reference to the Tool API tool ID.
   */
  protected string $tool_id = '';

  /**
   * Override for the MCP tool name.
   *
   * If not set, defaults to tool_id.
   */
  protected ?string $mcp_name = NULL;

  /**
   * Override for the tool description.
   */
  protected ?string $description = NULL;

  /**
   * The authentication mode for this tool.
   *
   * Possible values: 'required', 'optional', 'disabled'.
   *
   * @var string
   */
  protected string $authentication_mode = 'optional';

  /**
   * Array of required OAuth scope IDs.
   *
   * Empty array means no scope restrictions (any authenticated user can
   * execute the tool). Scopes are only validated when authentication_mode
   * is 'required' or 'optional'.
   *
   * @var array
   */
  protected array $scopes = [];

  /**
   * Gets the Tool API tool ID.
   *
   * @return string
   *   The tool ID from Tool API.
   */
  public function getToolId(): string {
    return $this->tool_id;
  }

  /**
   * Gets the MCP tool name.
   *
   * Returns the custom MCP name override if set, otherwise the tool_id.
   *
   * @return string
   *   The MCP tool name.
   */
  public function getMcpName(): string {
    return $this->mcp_name ?? $this->tool_id;
  }

  /**
   * Gets the tool description override.
   *
   * @return string|null
   *   The description override, or NULL if not set.
   */
  public function getDescription(): ?string {
    return $this->description;
  }

  /**
   * Gets the authentication mode for this tool.
   *
   * @return string
   *   One of: 'required', 'optional', 'disabled'.
   */
  public function getAuthenticationMode(): string {
    return $this->authentication_mode ?? 'optional';
  }

  /**
   * Sets the authentication mode for this tool.
   *
   * @param string $mode
   *   One of: 'required', 'optional', 'disabled'.
   *
   * @return $this
   *   The entity for chaining.
   *
   * @throws \InvalidArgumentException
   *   If the mode is not one of the allowed values.
   */
  public function setAuthenticationMode(string $mode): self {
    if (!in_array($mode, ['required', 'optional', 'disabled'], TRUE)) {
      throw new \InvalidArgumentException('Invalid authentication mode');
    }
    $this->authentication_mode = $mode;
    return $this;
  }

  /**
   * Checks if authentication is required for this tool.
   *
   * @return bool
   *   TRUE if authentication is required, FALSE otherwise.
   */
  public function isAuthenticationRequired(): bool {
    return $this->getAuthenticationMode() === 'required';
  }

  /**
   * Checks if authentication is enabled for this tool.
   *
   * Returns TRUE for both 'required' and 'optional' modes, indicating that
   * authentication metadata should be included in tool responses.
   *
   * @return bool
   *   TRUE if authentication is enabled (required or optional), FALSE if
   *   disabled.
   */
  public function requiresAuthentication(): bool {
    return $this->getAuthenticationMode() !== 'disabled';
  }

  /**
   * Gets the required OAuth scopes for this tool.
   *
   * @return array
   *   Array of scope IDs (strings).
   */
  public function getScopes(): array {
    return $this->scopes;
  }

  /**
   * Gets the required OAuth scope names by loading scope entities.
   *
   * This method loads the actual scope entities and extracts their names,
   * ensuring proper scope name resolution rather than string manipulation.
   *
   * @return array
   *   Array of scope names (strings).
   */
  public function getScopeNames(): array {
    $scope_names = [];
    try {
      $scope_storage = \Drupal::entityTypeManager()->getStorage('oauth2_scope');
      foreach ($this->scopes as $scope_id) {
        try {
          $scope = $scope_storage->load($scope_id);
          if ($scope !== NULL) {
            $scope_names[] = $scope->getName();
          }
        }
        catch (\Exception $e) {
          // Skip scopes that fail to load.
          continue;
        }
      }
    }
    catch (\Exception $e) {
      // If scope storage fails, return empty array.
      return [];
    }
    return $scope_names;
  }

  /**
   * Sets the required OAuth scopes for this tool.
   *
   * @param array $scopes
   *   Array of scope IDs.
   *
   * @return $this
   *   The entity for chaining.
   */
  public function setScopes(array $scopes): static {
    $this->scopes = $scopes;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);

    // Ensure tool_id is set.
    if (empty($this->tool_id)) {
      throw new \InvalidArgumentException('The tool_id field is required.');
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
