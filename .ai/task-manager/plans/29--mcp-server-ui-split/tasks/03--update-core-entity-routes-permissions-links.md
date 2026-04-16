---
id: 3
group: "core-cleanup"
dependencies: [1]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Update core entity annotation, routes, permissions, and links

## Objective
Modify `mcp_server` core files to remove relocated admin concerns: update `McpPromptConfig` entity handlers to point at `mcp_server_ui` namespace, strip relocated routes/permissions/links from core YAML files, add the new `access mcp server` runtime permission, and update the `/_mcp` route requirement.

## Skills Required
- drupal-backend: Entity annotation, routing, permission, and link YAML editing; Drupal permission system.

## Acceptance Criteria
- [ ] `McpPromptConfig` entity `handlers` annotation points form classes to `Drupal\mcp_server_ui\Form\McpPromptConfigForm` and list_builder to `Drupal\mcp_server_ui\McpPromptConfigListBuilder`
- [ ] `admin_permission` removed from `McpPromptConfig` annotation (permission checked via route `_permission` instead)
- [ ] `mcp_server.routing.yml` contains exactly: `mcp_server.handle`, `entity.mcp_tool_config.collection`, `entity.mcp_tool_config.add_form`, `entity.mcp_tool_config.edit_form`, `entity.mcp_tool_config.delete_form`, `mcp_server.tool_autocomplete`
- [ ] `mcp_server.handle` route requirement changed to `_permission: 'access mcp server'`
- [ ] `mcp_server.permissions.yml` contains exactly: `access mcp server` (new, `restrict access: true`), `access mcp server prompts`, `administer mcp tool configurations`
- [ ] `mcp_server.links.menu.yml` deleted (was the only entry and it moved to UI)
- [ ] `mcp_server.links.action.yml` retains only `mcp_server.tool_config_add`
- [ ] `mcp_server.links.task.yml` retains only `mcp_server.tools`, with `base_route` updated to `mcp_server_ui.settings`
- [ ] `drush cr` succeeds after changes

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- The `access mcp server` permission: `title: 'Access MCP server'`, `description` noting it gates `/_mcp` and ships ungranted, `restrict access: true`
- Entity `links` annotation stays intact (URL paths don't require UI module to parse)
- No backward compatibility shims

## Input Dependencies
- Task 1: UI submodule YAML files must exist so the relocated entries have a destination
- Current `McpPromptConfig.php` entity file must be readable

## Output Artifacts
- Updated `src/Entity/McpPromptConfig.php` with new handler namespaces
- Trimmed `mcp_server.routing.yml`, `mcp_server.permissions.yml`, `mcp_server.links.action.yml`, `mcp_server.links.task.yml`
- Deleted `mcp_server.links.menu.yml`
- New `access mcp server` permission in core

## Implementation Notes
<details>

### Entity annotation update

1. Read `src/Entity/McpPromptConfig.php`. Find the `#[ConfigEntityType(...)]` attribute (or `@ConfigEntityType` annotation). Update:
   - `list_builder` handler → `Drupal\mcp_server_ui\McpPromptConfigListBuilder`
   - `form.add` and `form.edit` → `Drupal\mcp_server_ui\Form\McpPromptConfigForm`
   - Remove `admin_permission = "administer mcp prompt configurations"` if present
   - Keep `form.delete` as `Drupal\Core\Entity\EntityDeleteForm` (core class)
   - Keep `storage` as `Drupal\Core\Config\Entity\ConfigEntityStorage`
   - Keep all `links` entries unchanged

### Routing update

2. Read `mcp_server.routing.yml`. Remove these routes:
   - `entity.mcp_prompt_config.collection`
   - `entity.mcp_prompt_config.add_form`
   - `entity.mcp_prompt_config.edit_form`
   - `entity.mcp_prompt_config.delete_form`
   - `mcp_server.resource_plugin_settings`

3. In `mcp_server.handle`, change `_permission: 'access content'` to `_permission: 'access mcp server'`.

### Permissions update

4. In `mcp_server.permissions.yml`:
   - Remove `administer mcp prompt configurations`
   - Add:
     ```yaml
     'access mcp server':
       title: 'Access MCP server'
       description: 'Allows access to the MCP server endpoint. Ships ungranted by default; grant to roles that should reach /_mcp.'
       restrict access: true
     ```
   - Keep `access mcp server prompts` and `administer mcp tool configurations` unchanged.

### Links update

5. Delete `mcp_server.links.menu.yml` entirely (the sole `mcp_server.admin` entry moved to UI).

6. In `mcp_server.links.action.yml`, remove the `mcp_server.prompt_config_add` entry. Keep only `mcp_server.tool_config_add`.

7. In `mcp_server.links.task.yml`, remove `mcp_server.resources` and `mcp_server.prompts` entries. Keep only `mcp_server.tools`. Update its `base_route` to `mcp_server_ui.settings`.

8. Run `drush cr` to validate.

</details>
