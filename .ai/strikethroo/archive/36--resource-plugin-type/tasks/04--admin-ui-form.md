---
id: 4
group: "admin-ui"
dependencies: [1, 2]
status: "completed"
created: "2026-04-19"
skills:
  - drupal-backend
---

# Admin UI Form for Resource Providers

## Objective

Give site builders an enable/disable + per-plugin configuration screen for resource provider plugins, structurally identical to the existing `ResourcePluginSettingsForm` for templates, and expose it as a local task on the MCP server admin page.

## Skills Required

- `drupal-backend` — `ConfigFormBase`, plugin manager injection, routing, tabs/local tasks.

## Acceptance Criteria

- [ ] `modules/mcp_server_ui/src/Form/ResourceProviderSettingsForm.php` exists and mirrors `ResourcePluginSettingsForm.php` line-for-line, differing only in:
  - Config object name (`mcp_server.resource_providers`).
  - Injected plugin manager (`plugin.manager.mcp_server.resource_provider`).
  - Form ID (`mcp_server_resource_provider_settings`).
  - Class name.
- [ ] New route `mcp_server.resource_provider_settings` at path `/admin/config/services/mcp-server/resource-providers` in `modules/mcp_server_ui/mcp_server_ui.routing.yml`, requiring permission `administer mcp server`.
- [ ] New local task link `mcp_server.resource_providers` added to `modules/mcp_server_ui/mcp_server_ui.links.task.yml`, base route `mcp_server_ui.settings`, weight `5` (between Resources and Prompts).
- [ ] Plugins whose `module_dependencies` are not all installed have the enable checkbox disabled and show a warning (identical behavior to the templates form).
- [ ] Saving the form writes to `mcp_server.resource_providers:plugins` and invalidates the `mcp_server:discovery` cache tag.
- [ ] `phpcs` and `phpstan` pass on new files.

## Technical Requirements

- Reuse `PluginSelectionFormTrait` only if present and already used that way in `ResourcePluginSettingsForm`. If `ResourcePluginSettingsForm` does NOT use it, do not introduce it here (keep diff parity). Confirm by reading `ResourcePluginSettingsForm.php` first.
- The form must call `Cache::invalidateTags(['mcp_server:discovery'])` in its submit handler, matching the existing form.

## Input Dependencies

- Task 01: `ResourceProviderManager` service.
- Task 02: `mcp_server.resource_providers` schema (so `$this->config(...)->save()` validates correctly).

## Output Artifacts

- `modules/mcp_server_ui/src/Form/ResourceProviderSettingsForm.php`
- Updated `modules/mcp_server_ui/mcp_server_ui.routing.yml`
- Updated `modules/mcp_server_ui/mcp_server_ui.links.task.yml`

## Implementation Notes

<details>

**Form class** — copy `ResourcePluginSettingsForm.php` verbatim and do a strict find/replace:
- `ResourcePluginSettingsForm` → `ResourceProviderSettingsForm`
- `ResourceTemplateManager` → `ResourceProviderManager`
- `$resourceTemplateManager` → `$resourceProviderManager`
- `plugin.manager.mcp_server.resource_template` → `plugin.manager.mcp_server.resource_provider`
- `mcp_server.resource_plugins` → `mcp_server.resource_providers`
- `mcp_server_resource_plugin_settings` (form ID) → `mcp_server_resource_provider_settings`
- docblocks updated to say "Resource Provider" instead of "resource template plugin"

Confirm the existing form reads by opening `modules/mcp_server_ui/src/Form/ResourcePluginSettingsForm.php`. Note: it uses `ResourceTemplateManager::getAvailableDefinitions()` — the new manager must expose the same method (already specified in Task 01 since the base manager mirrors `ResourceTemplateManager`).

**Routing** — append to `modules/mcp_server_ui/mcp_server_ui.routing.yml`:

```yaml
mcp_server.resource_provider_settings:
  path: '/admin/config/services/mcp-server/resource-providers'
  defaults:
    _form: '\Drupal\mcp_server_ui\Form\ResourceProviderSettingsForm'
    _title: 'MCP Resource Provider Settings'
  requirements:
    _permission: 'administer mcp server'
```

**Local task** — append to `modules/mcp_server_ui/mcp_server_ui.links.task.yml`:

```yaml
mcp_server.resource_providers:
  route_name: mcp_server.resource_provider_settings
  base_route: mcp_server_ui.settings
  title: 'Resource Providers'
  weight: 5
```

**Verification:**
```bash
cd /var/www/html && vendor/bin/drush cache:rebuild
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_ui/
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_ui/
```

After cache rebuild, visit `/admin/config/services/mcp-server/resource-providers` as admin to confirm the form renders.

</details>
