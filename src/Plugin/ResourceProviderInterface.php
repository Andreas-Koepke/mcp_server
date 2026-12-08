<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableDependencyInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Resource\CacheableResourceContent;

/**
 * Interface for Resource Provider plugins.
 *
 * Resource provider plugins enumerate concrete MCP resources (fully qualified
 * URIs) and supply their content. They are registered via
 * `Builder::addResource()` and surface through `resources/list`, in contrast
 * with Resource Template plugins which are registered via
 * `Builder::addResourceTemplate()` for parameterized URI templates.
 *
 * The plugin's cacheability describes the list getResources() returns, not
 * the content: content carries its own on CacheableResourceContent.
 */
interface ResourceProviderInterface extends PluginInspectionInterface, CacheableDependencyInterface {

  /**
   * Returns the resource provider type identifier.
   *
   * @return string
   *   The resource provider type (typically the plugin ID).
   */
  public function getResourceType(): string;

  /**
   * Returns the human-readable title.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The title of this resource provider.
   */
  public function getTitle(): TranslatableMarkup;

  /**
   * Returns the description.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup|null
   *   The description of this resource provider, or NULL if none.
   */
  public function getDescription(): ?TranslatableMarkup;

  /**
   * Returns array of module machine names this provider depends on.
   *
   * @return array
   *   Array of module machine names (e.g., ['node']).
   */
  public function getDependencies(): array;

  /**
   * Returns all concrete resources provided by this plugin.
   *
   * The server caches this list and builds it again only when one of the
   * plugin's cache tags is invalidated or its max-age expires, and keeps one
   * list for each value of the plugin's cache contexts. A list built from an
   * entity query declares the entity type's list cache tag, and a list that
   * depends on the current user declares the matching contexts. Max-age 0
   * builds the list on every request.
   * Saving provider configuration invalidates the list. To invalidate a
   * specific provider's list, use the mcp_server_resource_list:<plugin_id> tag.
   *
   * @return array
   *   Array of resource definitions with keys:
   *   - uri: string - The fully-qualified resource URI (required).
   *   - name: string - Human-readable name (required).
   *   - description: string - Resource description (optional).
   *   - mimeType: string - MIME type of resource content (optional).
   *   - size: int - Advertised size in bytes (optional).
   */
  public function getResources(): array;

  /**
   * Gets the content for a specific concrete resource URI.
   *
   * @param string $uri
   *   One of the URIs enumerated by getResources().
   *
   * @return \Drupal\mcp_server\Resource\CacheableResourceContent|null
   *   The resource content DTO, or NULL if the URI is not handled by this
   *   plugin. The DTO is cached with CACHE_PERMANENT max-age by default.
   *   To opt out of caching, attach a CacheableMetadata with
   *   setCacheMaxAge(0). The cache key is derived from the URI and the
   *   resolved cache contexts declared in the DTO's metadata. The max-age,
   *   capped by the resource_max_ttl setting, also tells clients how long
   *   they may cache the read. Shared caches may keep it only when the
   *   caller is anonymous and the metadata has no cache contexts.
   */
  public function getResourceContent(string $uri): ?CacheableResourceContent;

  /**
   * Checks access for a specific resource URI.
   *
   * @param string $uri
   *   The resource URI.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result with cacheability metadata.
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface;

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

  /**
   * Builds configuration form elements for this plugin.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   *
   * @return array
   *   The modified form array with plugin configuration elements.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array;

  /**
   * Validates the configuration form.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state): void;

  /**
   * Handles submission of the configuration form.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void;

}
