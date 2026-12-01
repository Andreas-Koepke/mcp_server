<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Resource\CacheableResourceContent;

/**
 * Interface for Resource Template Provider plugins.
 *
 * Resource template provider plugins enumerate parameterized URI templates
 * and supply content for matching URIs. They are registered via
 * `Builder::addResourceTemplate()` and surface through
 * `resources/templates/list`, in contrast with Resource Provider plugins
 * which enumerate fully qualified URIs registered via
 * `Builder::addResource()`.
 */
interface ResourceTemplateProviderInterface extends PluginInspectionInterface {

  /**
   * Returns the resource template type identifier.
   *
   * @return string
   *   The resource type (e.g., 'content_entity', 'config_entity').
   */
  public function getResourceType(): string;

  /**
   * Returns the human-readable title.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The title of this resource template provider.
   */
  public function getTitle(): TranslatableMarkup;

  /**
   * Returns the description.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup|null
   *   The description of this resource template provider, or NULL if none.
   */
  public function getDescription(): ?TranslatableMarkup;

  /**
   * Returns array of module machine names this resource depends on.
   *
   * @return array
   *   Array of module machine names (e.g., ['jsonapi', 'views']).
   */
  public function getDependencies(): array;

  /**
   * Returns the URI template pattern.
   *
   * @return string
   *   The URI template (e.g., 'drupal://entity/{entity_type}/{entity_id}').
   */
  public function getUriTemplate(): string;

  /**
   * Returns all available resources provided by this template.
   *
   * @return array
   *   Array of resource definitions with keys:
   *   - uri: string - The resource URI
   *   - name: string - Human-readable name
   *   - description: string - Resource description
   *   - mimeType: string - MIME type of resource content
   */
  public function getResources(): array;

  /**
   * Declares completion providers for the template's URI variables.
   *
   * Each declaration mirrors the prompt-argument completion shape: a plugin ID
   * with optional plugin configuration. Multiple providers may be declared for
   * a single variable, in which case their completions are combined. Array
   * keys MUST match placeholder names in the supplied URI template so the MCP
   * SDK can route completion requests to the right provider.
   *
   * @param string $uri_template
   *   The concrete URI template being registered. Providers that expose more
   *   than one template can use it to configure completions per template.
   *
   * @return array<string, array<int, array{plugin_id: string, configuration?: array<string, mixed>}>>
   *   Provider declarations keyed by URI-template variable name. Each value is
   *   an ordered list of declarations, where every declaration has a
   *   'plugin_id' and an optional 'configuration' array passed to the plugin.
   */
  public function getCompletionProviders(string $uri_template): array;

  /**
   * Gets the content for a specific resource URI.
   *
   * @param string $uri
   *   The resource URI.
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

}
