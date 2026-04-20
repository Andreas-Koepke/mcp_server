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
  getResourceContent(string $uri): ?array;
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
