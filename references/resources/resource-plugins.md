# Resource Plugins

How MCP resources are provided via Drupal plugins.

Resource template plugins are discovered via `#[ResourceTemplate]` attributes.
Manager: `ResourceTemplateManager` (`src/Plugin/ResourceTemplateManager.php`).

## Interface

`ResourceTemplateInterface` (`src/Plugin/ResourceTemplateInterface.php`):

```php
interface ResourceTemplateInterface {
  getResourceType(): string;
  getUriTemplate(): string;    // e.g., 'drupal://entity/{entity_type}/{entity_id}'
  getResources(): array;       // each: uri, name, description, mimeType
  getResourceContent(string $uri): ?array;
  checkAccess(string $uri, AccountInterface $account): AccessResultInterface;
  isEnabled(): bool;
}
```

## Configuration

Resource plugins are configured via the `mcp_server.resource_plugins` config object (not
config entities). Each entry has `id`, `enabled`, and `configuration`. Admin form:
`Drupal\mcp_server_ui\Form\ResourcePluginSettingsForm`
(`modules/mcp_server_ui/src/Form/ResourcePluginSettingsForm.php`) at
`/admin/config/services/mcp-server/resources` (provided by the `mcp_server_ui`
sub-module).

## Registration

During server build, `McpServerFactory::registerResources()` reads the
`mcp_server.resource_plugins` config, filters for enabled plugins, instantiates each via
`ResourceTemplateManager`, and registers resources with the SDK via
`$builder->addResourceTemplate()`.

## Built-in Plugins

> **Note:** These plugins are shipped by the `mcp_server_examples` submodule.
> Enable it with `drush en mcp_server_examples`.

**ContentEntityResourceTemplate** (`Drupal\mcp_server_examples\Plugin\ResourceTemplate\ContentEntityResourceTemplate`) — Exposes Drupal content entities as MCP resources using JSON:API serialization. URI pattern: `drupal://entity/{entity_type}/{entity_id}`.
