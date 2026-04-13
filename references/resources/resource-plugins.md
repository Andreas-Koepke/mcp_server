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
`ResourcePluginSettingsForm` at `/admin/config/services/mcp-server/resources`.

## Bridge

`McpResourceBridgeService` (`src/McpResourceBridgeService.php`) resolves URIs to the
matching plugin by extracting the URI scheme (prefix before first `{`) and matching it
against registered templates. During server build, resource templates are registered with
the SDK via `addResourceTemplate()`.
