---
id: 1
group: "core-contract"
dependencies: []
status: "completed"
created: "2026-04-19"
skills:
  - drupal-backend
  - php
---

# Core Plugin Contract for Resource Provider

## Objective

Introduce the `ResourceProvider` plugin type in `mcp_server` core: attribute, interface, abstract base, plugin manager, and service registration. This is the foundation every other task in plan 36 builds on.

## Skills Required

- `drupal-backend` — `DefaultPluginManager`, attribute-based discovery, service wiring.
- `php` — PHP 8.3 typed properties and readonly constructor promotion.

## Acceptance Criteria

- [ ] `src/Attribute/ResourceProvider.php` exists and mirrors `ResourceTemplate` attribute (id, label, description, module_dependencies, `TARGET_CLASS`).
- [ ] `src/Plugin/ResourceProviderInterface.php` defines `getResources()`, `getResourceContent(string $uri): ?array`, `checkAccess()`, `getConfiguration()`, `setConfiguration()`, `isEnabled()`, `getDependencies()`, `getTitle()`, `getDescription()`, `getResourceType()`, plus the form hooks (`buildConfigurationForm`, `validateConfigurationForm`, `submitConfigurationForm`).
- [ ] `src/Plugin/ResourceProviderBase.php` implements shared plumbing (configuration merge, default enabled flag, default `checkAccess()` returning `AccessResult::forbidden()`, empty form hooks), analogous to `ResourceTemplateBase`.
- [ ] `src/Plugin/ResourceProviderManager.php` extends `DefaultPluginManager`, uses `AttributeClassDiscovery` on subdir `Plugin/ResourceProvider`, alter hook `mcp_server_resource_provider`, cache key `mcp_server_resource_provider_plugins` with tag `mcp_server:resource_providers`, and has a `createInstance()` that calls `::create(ContainerInterface, …)` if available (matching `ResourceTemplateManager`).
- [ ] Service `plugin.manager.mcp_server.resource_provider` is registered in `mcp_server.services.yml`.
- [ ] `phpcs --standard=Drupal,DrupalPractice` and `phpstan analyse` both pass on the new files.

## Technical Requirements

- PHP 8.3, strict types, `final` where possible, `readonly` constructor params.
- Mirror the shape of `src/Attribute/ResourceTemplate.php`, `src/Plugin/ResourceTemplateInterface.php`, `src/Plugin/ResourceTemplateBase.php`, and `src/Plugin/ResourceTemplateManager.php`.
- `getResources()` returns `array<int, array{uri: string, name: string, description?: string, mimeType?: string, size?: int}>` (plural even for single-URI plugins).
- `getResourceContent(string $uri): ?array` returns `['uri' => string, 'mimeType' => string, 'text' => string]` or `['uri' => string, 'mimeType' => string, 'blob' => string]` (matching existing template method signature), or `NULL` for not-found.
- `checkAccess()` signature matches `ResourceTemplateInterface::checkAccess()`.

## Input Dependencies

None. Reads existing files under `src/Attribute/` and `src/Plugin/` to clone their style.

## Output Artifacts

- `src/Attribute/ResourceProvider.php`
- `src/Plugin/ResourceProviderInterface.php`
- `src/Plugin/ResourceProviderBase.php`
- `src/Plugin/ResourceProviderManager.php`
- Updated `mcp_server.services.yml` with `plugin.manager.mcp_server.resource_provider`.

## Implementation Notes

<details>

**Attribute** — copy `src/Attribute/ResourceTemplate.php` verbatim, rename class to `ResourceProvider`. Docblock should say "Resource Provider plugins enumerate one or more concrete MCP resources (not URI templates) and supply their content."

**Interface** — copy the public surface of `ResourceTemplateInterface`, but:
- Drop `getUriTemplate()` (concrete resources do not have parameterized templates).
- Keep `getResources()` and `getResourceContent()` with the **same** signatures currently used (`getResourceContent(string $uri): ?array`). The plan's original idea of a dedicated value object is dropped in favor of the existing array shape so the registration handler in the factory (Task 03) stays trivial.
- `getResources()` entries must include `uri` (string) and `name` (string); may include `description` (string), `mimeType` (string), `size` (int).

**Base class** — copy `ResourceTemplateBase` as a starting point, drop the `parseUri()` helper (that was entity-specific), keep `defaultConfiguration()`, empty form hooks, and the default `checkAccess()` that returns `AccessResult::forbidden('Resource access not implemented')`. Note: `getResourceType()` should return `$this->pluginDefinition['id']`.

**Manager** — copy `ResourceTemplateManager` verbatim, rename class, and change:
- subdir string → `'Plugin/ResourceProvider'`
- interface FQCN → `'Drupal\mcp_server\Plugin\ResourceProviderInterface'`
- attribute FQCN → `'Drupal\mcp_server\Attribute\ResourceProvider'`
- alter info → `'mcp_server_resource_provider'`
- cache key → `'mcp_server_resource_provider_plugins'`, tag `['mcp_server:resource_providers']`

**Services** — add to `mcp_server.services.yml`:
```yaml
  plugin.manager.mcp_server.resource_provider:
    class: Drupal\mcp_server\Plugin\ResourceProviderManager
    parent: default_plugin_manager
    arguments:
      - '@service_container'
```
Place it right after `plugin.manager.mcp_server.resource_template` for locality.

**Verification after implementation:**
```bash
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/src/Attribute/ResourceProvider.php web/modules/contrib/mcp_server/src/Plugin/ResourceProvider*.php web/modules/contrib/mcp_server/mcp_server.services.yml
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/
```

</details>
