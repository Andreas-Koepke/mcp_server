---
id: 2
group: "class-migration"
dependencies: [1]
status: "pending"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Relocate Entity, Form, ListBuilder, Controller, and Trait to Bridge Module

## Objective
Move all Tool-API-specific PHP classes from `mcp_server` core into `mcp_server_tool_bridge`, re-namespace them under `Drupal\mcp_server_tool_bridge`, strip all OAuth/simple_oauth coupling from `McpToolConfig`, and remove the original files from core.

## Skills Required
- drupal-backend: Config entity annotations, handler references, Drupal DI
- php: Namespace refactoring, class relocation

## Acceptance Criteria
- [ ] `McpToolConfig` entity exists at `modules/mcp_server_tool_bridge/src/Entity/McpToolConfig.php` under namespace `Drupal\mcp_server_tool_bridge\Entity`
- [ ] `McpToolConfigForm` exists at `modules/mcp_server_tool_bridge/src/Form/McpToolConfigForm.php` under namespace `Drupal\mcp_server_tool_bridge\Form`
- [ ] `McpToolConfigListBuilder` exists at `modules/mcp_server_tool_bridge/src/McpToolConfigListBuilder.php` under namespace `Drupal\mcp_server_tool_bridge`
- [ ] `ToolAutocompleteController` exists at `modules/mcp_server_tool_bridge/src/Controller/ToolAutocompleteController.php` under namespace `Drupal\mcp_server_tool_bridge\Controller`
- [ ] `PluginSelectionFormTrait` copied to `modules/mcp_server_tool_bridge/src/Form/PluginSelectionFormTrait.php` (if needed by the form; otherwise skip)
- [ ] `ToolApi` plugin exists at `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php` under namespace `Drupal\mcp_server_tool_bridge\Plugin\Tool`
- [ ] `McpToolConfig` no longer has `authentication_mode`, `scopes` properties, getters, or setters
- [ ] `McpToolConfig` no longer imports `Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface`
- [ ] `McpToolConfig`'s `config_export` lists only: `id`, `mcp_tool_name`, `tool_id`, `description`, `status`
- [ ] `McpToolConfig`'s `@ConfigEntityType` handlers point to the new bridge namespaces
- [ ] `McpToolConfigForm` has no OAuth scope fields, no `getAvailableScopes()` method, no `simple_oauth` imports
- [ ] `McpToolConfigForm`'s `submitForm()` no longer processes scope checkboxes
- [ ] `McpToolConfigListBuilder`'s `buildHeader()`/`buildRow()` no longer show `authentication_mode` column
- [ ] All original files removed from `mcp_server/src/` (Entity/McpToolConfig.php, Form/McpToolConfigForm.php, McpToolConfigListBuilder.php, Controller/ToolAutocompleteController.php, Plugin/Tool/ToolApi.php)
- [ ] `grep -rE "simple_oauth|OAuth2Scope" modules/mcp_server_tool_bridge/src/` returns empty

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `McpToolConfig` annotation handlers must reference `Drupal\mcp_server_tool_bridge\McpToolConfigListBuilder` and `Drupal\mcp_server_tool_bridge\Form\McpToolConfigForm`
- `McpToolConfig::postSave()` and `::postDelete()` must still invalidate `mcp_server:discovery` cache tag
- `McpToolConfig::preSave()` validation on `tool_id` and `mcp_tool_name` remains unchanged
- `McpToolConfigForm` autocomplete route reference changes from `mcp_server.tool_autocomplete` to `mcp_server_tool_bridge.tool_autocomplete`
- `McpToolConfigForm` still depends on `plugin.manager.mcp_server.tool` service (this lives in core and is correct)
- `ToolApi` plugin: namespace changes but the `#[Tool]` attribute stays the same. The `id: 'tool_api'` remains. Imports from `Drupal\mcp_server\Attribute\Tool`, `Drupal\mcp_server\Plugin\ToolPluginBase` remain as cross-module references to core's published API.
- `ToolAutocompleteController` still references `plugin.manager.mcp_server.tool` (core service).

## Input Dependencies
- Task 1: Submodule directory structure must exist

## Output Artifacts
- All relocated PHP classes in the bridge module, properly namespaced
- Core `src/` tree with no remnants of the moved classes
- OAuth-stripped `McpToolConfig` entity

## Implementation Notes
<details>

### Detailed Steps

#### 1. Relocate McpToolConfig entity

Copy `src/Entity/McpToolConfig.php` → `modules/mcp_server_tool_bridge/src/Entity/McpToolConfig.php`.

Changes required:
- Namespace: `Drupal\mcp_server_tool_bridge\Entity`
- **Remove** `use Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface;`
- **Remove** the `$authentication_mode` property and its docblock
- **Remove** the `$scopes` property and its docblock
- **Remove** methods: `getAuthenticationMode()`, `setAuthenticationMode()`, `isAuthenticationRequired()`, `requiresAuthentication()`, `getScopes()`, `getScopeNames()`, `setScopes()`
- **Update** `config_export` in the annotation: remove `"authentication_mode"` and `"scopes"`, keep `"id"`, `"mcp_tool_name"`, `"tool_id"`, `"description"`, `"status"`
- **Update** handler references in `@ConfigEntityType`:
  - `"list_builder" = "Drupal\mcp_server_tool_bridge\McpToolConfigListBuilder"`
  - `"add" = "Drupal\mcp_server_tool_bridge\Form\McpToolConfigForm"`
  - `"edit" = "Drupal\mcp_server_tool_bridge\Form\McpToolConfigForm"`
- Keep `postSave()`, `postDelete()`, `preSave()` as-is (they don't reference OAuth)
- Keep `Cache::invalidateTags(['mcp_server:discovery'])` calls

#### 2. Relocate McpToolConfigForm

Copy `src/Form/McpToolConfigForm.php` → `modules/mcp_server_tool_bridge/src/Form/McpToolConfigForm.php`.

Changes required:
- Namespace: `Drupal\mcp_server_tool_bridge\Form`
- **Remove** `use Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface;`
- **Update** `use Drupal\mcp_server\Entity\McpToolConfig;` → `use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;`
- **Keep** `use Drupal\mcp_server\Plugin\ToolPluginManager;` (core service, cross-module reference is valid)
- In `form()`: **Remove** the `$form['authentication_mode']` and `$form['scopes']` elements entirely
- In `submitForm()`: **Remove** the scopes filtering logic (`$scopes = array_filter(...)` and `$entity->setScopes(...)`)
- **Remove** the `getAvailableScopes()` method entirely
- **Update** autocomplete route: `'#autocomplete_route_name' => 'mcp_server_tool_bridge.tool_autocomplete'`

#### 3. Relocate McpToolConfigListBuilder

Copy `src/McpToolConfigListBuilder.php` → `modules/mcp_server_tool_bridge/src/McpToolConfigListBuilder.php`.

Changes:
- Namespace: `Drupal\mcp_server_tool_bridge`
- In `buildHeader()`: **Remove** `$header['authentication_mode']` line
- In `buildRow()`: **Remove** `$row['authentication_mode']` line
- Update the `@var` docblock in `buildRow()` to reference `\Drupal\mcp_server_tool_bridge\Entity\McpToolConfig`

#### 4. Relocate ToolAutocompleteController

Copy `src/Controller/ToolAutocompleteController.php` → `modules/mcp_server_tool_bridge/src/Controller/ToolAutocompleteController.php`.

Changes:
- Namespace: `Drupal\mcp_server_tool_bridge\Controller`
- Keep `use Drupal\mcp_server\Plugin\ToolPluginManager;` (core service)

#### 5. Relocate ToolApi plugin

Copy `src/Plugin/Tool/ToolApi.php` → `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`.

Changes:
- Namespace: `Drupal\mcp_server_tool_bridge\Plugin\Tool`
- Keep `use Drupal\mcp_server\Attribute\Tool;` and `use Drupal\mcp_server\Plugin\ToolPluginBase;` (core's public API)
- No other changes needed — the class doesn't reference McpToolConfig or OAuth

#### 6. Copy PluginSelectionFormTrait (if needed)

Check if `McpToolConfigForm` actually uses `PluginSelectionFormTrait`. Based on the current source, it does NOT use the trait — the form is a simple EntityForm. **Skip this step** unless the form references it.

#### 7. Delete originals from core

Remove:
- `src/Entity/McpToolConfig.php`
- `src/Form/McpToolConfigForm.php`
- `src/McpToolConfigListBuilder.php`
- `src/Controller/ToolAutocompleteController.php`
- `src/Plugin/Tool/ToolApi.php`

#### 8. Verify

- `grep -rE "simple_oauth|OAuth2Scope" modules/mcp_server_tool_bridge/src/` → empty
- `grep -r "Drupal\\\\mcp_server\\\\Entity\\\\McpToolConfig" modules/mcp_server_tool_bridge/src/` → should NOT appear (should be `mcp_server_tool_bridge` namespace)
- All PHP files have `declare(strict_types=1);`

</details>
