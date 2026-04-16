---
id: 1
group: "submodule-scaffold"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create mcp_server_ui submodule skeleton and all YAML config files

## Objective
Establish the `mcp_server_ui` bundled submodule directory structure and all its YAML declaration files: `.info.yml`, `.routing.yml`, `.permissions.yml`, `.links.menu.yml`, `.links.action.yml`, `.links.task.yml`, and `.module`. This task also creates the empty PHP source directories.

## Skills Required
- drupal-backend: Drupal module authoring, `.info.yml`, routing, permissions, and link YAML conventions.

## Acceptance Criteria
- [ ] `modules/mcp_server_ui/` directory exists with all required YAML files
- [ ] `mcp_server_ui.info.yml` declares `type: module`, `package`, `core_version_requirement: ^10 || ^11`, `dependencies: [mcp_server:mcp_server]`, and `configure: mcp_server_ui.settings`
- [ ] `mcp_server_ui.module` contains only docblock and `declare(strict_types=1);`
- [ ] `mcp_server_ui.routing.yml` declares: `entity.mcp_prompt_config.collection`, `entity.mcp_prompt_config.add_form`, `entity.mcp_prompt_config.edit_form`, `entity.mcp_prompt_config.delete_form`, `mcp_server.resource_plugin_settings`, and `mcp_server_ui.settings` (new settings route at `/admin/config/services/mcp-server/settings`)
- [ ] `mcp_server_ui.permissions.yml` declares: `administer mcp prompt configurations` and `administer mcp server` (both with `restrict access: true`)
- [ ] `mcp_server_ui.links.menu.yml` has `mcp_server.admin` entry routing to `mcp_server_ui.settings`, parent `system.admin_config_services`
- [ ] `mcp_server_ui.links.action.yml` has `mcp_server.prompt_config_add` entry
- [ ] `mcp_server_ui.links.task.yml` has `mcp_server.resources` and `mcp_server.prompts` entries with `base_route: mcp_server_ui.settings`
- [ ] `src/Form/` and `tests/src/Functional/` subdirectories exist under the submodule
- [ ] `drush cr` succeeds with the new submodule present (but not yet enabled)

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- All routes in `mcp_server_ui.routing.yml` must reference form classes under `Drupal\mcp_server_ui\Form\` namespace (the classes will be created in task 2)
- The new `mcp_server_ui.settings` route: path `/admin/config/services/mcp-server/settings`, `_form: '\Drupal\mcp_server_ui\Form\McpServerSettingsForm'`, `_permission: 'administer mcp server'`, `_title: 'MCP Server Settings'`
- Prompt routes use `_permission: 'administer mcp prompt configurations'`; resource settings route uses `_permission: 'administer mcp server'`

## Input Dependencies
None — this is a foundational task.

## Output Artifacts
- Complete `modules/mcp_server_ui/` directory tree with all YAML files and `.module`
- Empty `src/Form/` and `tests/src/Functional/` directories

## Implementation Notes
<details>

1. Create `modules/mcp_server_ui/` under the mcp_server module root.
2. Create `mcp_server_ui.info.yml`:
   ```yaml
   name: 'MCP Server UI'
   type: module
   description: 'Administrative interface for MCP Server configuration.'
   package: 'MCP'
   core_version_requirement: ^10 || ^11
   dependencies:
     - mcp_server:mcp_server
   configure: mcp_server_ui.settings
   ```
3. Create `mcp_server_ui.module`:
   ```php
   <?php

   declare(strict_types=1);

   /**
    * @file
    * MCP Server UI module.
    */
   ```
4. Create `mcp_server_ui.permissions.yml`:
   ```yaml
   'administer mcp prompt configurations':
     title: 'Administer MCP prompt configurations'
     description: 'Create, edit, and delete MCP prompt configurations.'
     restrict access: true

   'administer mcp server':
     title: 'Administer MCP server'
     description: 'Configure MCP server settings and resource plugin settings.'
     restrict access: true
   ```
5. Create `mcp_server_ui.routing.yml` — copy the four `entity.mcp_prompt_config.*` routes and `mcp_server.resource_plugin_settings` from the current `mcp_server.routing.yml`, updating form class references to `Drupal\mcp_server_ui\Form\*`. Add the new `mcp_server_ui.settings` route. Read `mcp_server.routing.yml` first to get exact route definitions.
6. Create `mcp_server_ui.links.menu.yml`:
   ```yaml
   mcp_server.admin:
     title: 'MCP Server'
     route_name: mcp_server_ui.settings
     description: 'Configure MCP Server settings.'
     parent: system.admin_config_services
     weight: 50
   ```
7. Create `mcp_server_ui.links.action.yml` — copy the `mcp_server.prompt_config_add` entry from `mcp_server.links.action.yml`.
8. Create `mcp_server_ui.links.task.yml` — copy `mcp_server.resources` and `mcp_server.prompts` from `mcp_server.links.task.yml`, updating `base_route` to `mcp_server_ui.settings`. Add a new `mcp_server_ui.settings` task entry as the default tab.
9. Create empty directories: `modules/mcp_server_ui/src/Form/` and `modules/mcp_server_ui/tests/src/Functional/`.
10. Run `drush cr` to validate no YAML parse errors.

</details>
