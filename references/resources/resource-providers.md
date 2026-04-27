# Resource Providers

How concrete MCP resources are exposed via Drupal plugins.

Resource Provider plugins are discovered via `#[ResourceProvider]` attributes.
Manager: `ResourceProviderManager` (`src/Plugin/ResourceProviderManager.php`).

Unlike Resource **Templates** (parameterized URIs registered with
`Builder::addResourceTemplate()` and surfaced via `resources/templates/list`),
Resource **Providers** enumerate fully-qualified URIs that are registered with
`Builder::addResource()` and surfaced via `resources/list`.

## Interface

`ResourceProviderInterface` (`src/Plugin/ResourceProviderInterface.php`):

```php
interface ResourceProviderInterface {
  getResourceType(): string;
  getResources(): array;       // each: uri, name, description?, mimeType?, size?
  getResourceContent(string $uri): ?CacheableResourceContent;
  checkAccess(string $uri, AccountInterface $account): AccessResultInterface;
  isEnabled(): bool;
}
```

`getResources()` is plural even for single-URI plugins — one plugin can
enumerate many concrete resources (e.g. one per vocabulary). Each entry in the
returned array is registered as a separate concrete resource with its own
handler closure.

`getResourceContent()` returns a `CacheableResourceContent` DTO wrapping an
array with keys `uri`, `mimeType`, and either `text` (UTF-8 string) or `blob`
(binary string), aligned with the SDK's `ResourceContents` wire shape.

## Configuration

Resource providers are configured via the `mcp_server.resource_providers` config
object (distinct from `mcp_server.resource_template_providers` used for templates). Each
entry has `id`, `enabled`, and `configuration`. Admin form:
`Drupal\mcp_server_ui\Form\ResourceProviderSettingsForm`
(`modules/mcp_server_ui/src/Form/ResourceProviderSettingsForm.php`) at
`/admin/config/services/mcp-server/resources` (provided by the
`mcp_server_ui` sub-module).

## Registration

During server build, `McpServerFactory::registerResourceProviders()` reads
`mcp_server.resource_providers`, filters for enabled plugins, instantiates each
via `ResourceProviderManager`, and registers one concrete resource per entry
from `getResources()` via `$builder->addResource()`. The handler closure invokes
the plugin's `checkAccess()` and throws
`Drupal\mcp_server\Exception\McpAuthorizationDeniedException` when access is
denied, or `\RuntimeException` when `getResourceContent()` returns `NULL`.

Keep `getResources()` cheap — it runs at `resources/list` time. Defer content
generation to `getResourceContent()`.

## Built-in Plugins

> **Note:** These plugins are shipped by the `mcp_server_examples` submodule.
> Enable it with `drush en mcp_server_examples`.

**ContentTypeListResource** (`Drupal\mcp_server_examples\Plugin\ResourceProvider\ContentTypeListResource`) — Exposes a single concrete resource at `drupal://content-types` returning a JSON list of `{id, label, description}` for each node content type defined on the site. Requires the `access content` permission.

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

## Caveats

Subscriptions and `notifications/resources/list_changed` are currently out of
scope. See `.ai/task-manager/scratch/resource-provider-notifications-followup.md`
for the follow-up plan.
