# Resource Template Provider Plugins

How MCP resource templates are provided via Drupal plugins.

Resource template provider plugins are discovered via `#[ResourceTemplateProvider]` attributes.
Manager: `ResourceTemplateProviderManager` (`src/Plugin/ResourceTemplateProviderManager.php`).

## Interface

`ResourceTemplateProviderInterface` (`src/Plugin/ResourceTemplateProviderInterface.php`):

```php
interface ResourceTemplateProviderInterface {
  getResourceType(): string;
  getUriTemplate(): string;    // e.g., 'drupal://entity/{entity_type}/{entity_id}'
  getResources(): array;       // each: uri, name, description, mimeType
  getResourceContent(string $uri): ?CacheableResourceContent;
  checkAccess(string $uri, AccountInterface $account): AccessResultInterface;
  isEnabled(): bool;
}
```

## Configuration

Resource template provider plugins are configured via the `mcp_server.resource_template_providers`
config object (not config entities). Each entry has `id`, `enabled`, and `configuration`.
Admin form: `Drupal\mcp_server_ui\Form\ResourceTemplateProviderSettingsForm`
(`modules/mcp_server_ui/src/Form/ResourceTemplateProviderSettingsForm.php`) at
`/admin/config/services/mcp-server/resource-templates` (provided by the `mcp_server_ui`
sub-module).

## Registration

During server build, `McpServerFactory::registerResources()` reads the
`mcp_server.resource_template_providers` config, filters for enabled plugins, instantiates each via
`ResourceTemplateProviderManager`, and registers resources with the SDK via
`$builder->addResourceTemplate()`.

## Built-in Plugins

> **Note:** These plugins are shipped by the `mcp_server_examples` submodule.
> Enable it with `drush en mcp_server_examples`.

**ContentEntityResourceTemplate** (`Drupal\mcp_server_examples\Plugin\ResourceTemplateProvider\ContentEntityResourceTemplate`) — Exposes Drupal content entities as MCP resources using JSON:API serialization. URI pattern: `drupal://entity/{entity_type}/{entity_id}`.

## Caching

Resource content is cached automatically by the MCP server layer. Plugins
declare cacheability by returning a `CacheableResourceContent` DTO from
`getResourceContent()`.

### Default behaviour

When `CacheableResourceContent::fromArray($content)` is called without a
`CacheableMetadata` argument, the content is stored with `CACHE_PERMANENT`
max-age and no cache contexts or tags. This is appropriate for content that
never changes.

### Declaring cache variance

```php
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\mcp_server\Resource\CacheableResourceContent;

public function getResourceContent(string $uri): ?CacheableResourceContent {
  $content = $this->buildContent($uri);
  if ($content === NULL) {
    return NULL;
  }
  $metadata = (new CacheableMetadata())
    ->addCacheTags(['my_entity_list'])
    ->addCacheContexts(['user.permissions']);
  return CacheableResourceContent::fromArray($content, $metadata);
}
```

### Opting out of caching

Return a DTO with `max-age: 0` to disable caching entirely:

```php
return CacheableResourceContent::fromArray(
  $content,
  (new CacheableMetadata())->setCacheMaxAge(0),
);
```

### Access metadata merge

The server layer evaluates `checkAccess()` on every request and merges its
cacheability metadata into the stored cache entry automatically. Plugins do
not need to repeat access-result cache contexts or tags in the DTO.

### Per-URI caching

The cache key is derived from the expanded URI
(e.g. `drupal://entity/node/42`) and the resolved cache contexts. A single
plugin instance may serve thousands of distinct URIs, each cached
independently.
