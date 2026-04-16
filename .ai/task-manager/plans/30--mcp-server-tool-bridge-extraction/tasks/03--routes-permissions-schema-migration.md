---
id: 3
group: "config-migration"
dependencies: [1]
status: "pending"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Migrate Routes, Permissions, Links, and Config Schema to Bridge Module

## Objective
Move all tool-config admin routes, the `administer mcp tool configurations` permission, any action/menu/task links, and the `mcp_tool_config.*` config schema from `mcp_server` core into `mcp_server_tool_bridge`.

## Skills Required
- drupal-backend: Drupal routing, permissions, links YAML, config schema

## Acceptance Criteria
- [ ] `mcp_server_tool_bridge.routing.yml` contains all 5 tool-config routes (collection, add, edit, delete, autocomplete) with controller/form references pointing to bridge namespaces
- [ ] `mcp_server.routing.yml` no longer contains any `entity.mcp_tool_config.*` or `mcp_server.tool_autocomplete` routes
- [ ] `mcp_server_tool_bridge.permissions.yml` contains `administer mcp tool configurations`
- [ ] `mcp_server.permissions.yml` no longer contains `administer mcp tool configurations`
- [ ] `mcp_server_tool_bridge.links.action.yml` contains the "Add MCP tool configuration" action link (if one existed in core)
- [ ] `modules/mcp_server_tool_bridge/config/schema/mcp_server_tool_bridge.schema.yml` contains the `mcp_server.mcp_tool_config.*` schema WITHOUT `authentication_mode` and `scopes` fields
- [ ] `config/schema/mcp_server.schema.yml` no longer contains the `mcp_server.mcp_tool_config.*` entry
- [ ] Paths for routes remain unchanged (e.g., `/admin/config/services/mcp-server/tools`)

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Route controller references must use bridge namespaces: `\Drupal\mcp_server_tool_bridge\Controller\ToolAutocompleteController::handleAutocomplete`
- Entity form references use `_entity_form: 'mcp_tool_config.add'` etc. (unchanged — Drupal resolves via entity type definition, not route module)
- Config schema key stays `mcp_server.mcp_tool_config.*` — the prefix is derived from the entity's `config_prefix`, not the module name
- The schema must match the stripped-down entity: `id`, `mcp_tool_name`, `tool_id`, `description`, `status` only

## Input Dependencies
- Task 1: Submodule directory and `config/schema/` dir must exist

## Output Artifacts
- `mcp_server_tool_bridge.routing.yml`
- `mcp_server_tool_bridge.permissions.yml`
- `mcp_server_tool_bridge.links.action.yml` (if applicable)
- `modules/mcp_server_tool_bridge/config/schema/mcp_server_tool_bridge.schema.yml`
- Updated `mcp_server.routing.yml` (tool routes removed)
- Updated `mcp_server.permissions.yml` (tool permission removed)
- Updated `config/schema/mcp_server.schema.yml` (tool config schema removed)

## Implementation Notes
<details>

### Step-by-step

#### 1. Create `mcp_server_tool_bridge.routing.yml`

```yaml
entity.mcp_tool_config.collection:
  path: '/admin/config/services/mcp-server/tools'
  defaults:
    _entity_list: 'mcp_tool_config'
    _title: 'MCP Tool Configurations'
  requirements:
    _permission: 'administer mcp tool configurations'

entity.mcp_tool_config.add_form:
  path: '/admin/config/services/mcp-server/tools/add'
  defaults:
    _entity_form: 'mcp_tool_config.add'
    _title: 'Add MCP Tool Configuration'
  requirements:
    _permission: 'administer mcp tool configurations'

entity.mcp_tool_config.edit_form:
  path: '/admin/config/services/mcp-server/tools/{mcp_tool_config}/edit'
  defaults:
    _entity_form: 'mcp_tool_config.edit'
    _title: 'Edit MCP Tool Configuration'
  requirements:
    _permission: 'administer mcp tool configurations'

entity.mcp_tool_config.delete_form:
  path: '/admin/config/services/mcp-server/tools/{mcp_tool_config}/delete'
  defaults:
    _entity_form: 'mcp_tool_config.delete'
    _title: 'Delete MCP Tool Configuration'
  requirements:
    _permission: 'administer mcp tool configurations'

mcp_server_tool_bridge.tool_autocomplete:
  path: '/admin/config/services/mcp-server/tools/autocomplete'
  defaults:
    _controller: '\Drupal\mcp_server_tool_bridge\Controller\ToolAutocompleteController::handleAutocomplete'
  requirements:
    _permission: 'administer mcp tool configurations'
  methods: [GET]
```

Note the autocomplete route name changes from `mcp_server.tool_autocomplete` to `mcp_server_tool_bridge.tool_autocomplete`.

#### 2. Edit `mcp_server.routing.yml`

Remove routes: `entity.mcp_tool_config.collection`, `entity.mcp_tool_config.add_form`, `entity.mcp_tool_config.edit_form`, `entity.mcp_tool_config.delete_form`, `mcp_server.tool_autocomplete`.

Keep: `mcp_server.handle`, all `entity.mcp_prompt_config.*` routes, `mcp_server.resource_plugin_settings`.

#### 3. Create `mcp_server_tool_bridge.permissions.yml`

```yaml
administer mcp tool configurations:
  title: 'Administer MCP tool configurations'
  description: 'Manage which Tool API tools are exposed as MCP tools'
  restrict access: true
```

#### 4. Edit `mcp_server.permissions.yml`

Remove the `administer mcp tool configurations` entry. Keep `administer mcp prompt configurations` and `access mcp server prompts`.

#### 5. Create `mcp_server_tool_bridge.links.action.yml` (if needed)

Check if there's an existing action link in `mcp_server.links.action.yml`. The exploration showed no `.links.*.yml` files exist for `mcp_server` currently, so this may be skipped. But if a link is needed for good UX:

```yaml
entity.mcp_tool_config.add_form:
  route_name: entity.mcp_tool_config.add_form
  title: 'Add MCP tool configuration'
  appears_on:
    - entity.mcp_tool_config.collection
```

#### 6. Create `modules/mcp_server_tool_bridge/config/schema/mcp_server_tool_bridge.schema.yml`

```yaml
mcp_server.mcp_tool_config.*:
  type: config_entity
  label: 'MCP Tool Configuration'
  mapping:
    id:
      type: string
      label: 'Machine name'
      constraints:
        NotBlank: []
        Length:
          max: 255
        Regex:
          pattern: '/^[a-z0-9_]+$/'
          message: 'The machine name must contain only lowercase letters, numbers, and underscores.'
    mcp_tool_name:
      type: label
      label: 'MCP Tool Name'
      constraints:
        NotBlank:
          message: 'The MCP Tool Name field is required.'
        Length:
          max: 255
          maxMessage: 'The MCP Tool Name cannot be longer than 255 characters.'
    tool_id:
      type: string
      label: 'Tool API Tool ID'
      constraints:
        NotBlank:
          message: 'The Tool API Tool ID field is required.'
        Length:
          max: 255
    description:
      type: text
      label: 'Description Override'
      nullable: true
    status:
      type: boolean
      label: 'Enabled'
```

Note: `authentication_mode` and `scopes` are **not included**.

#### 7. Edit `config/schema/mcp_server.schema.yml`

Remove the entire `mcp_server.mcp_tool_config.*` block (lines ~39–91 in current file). Keep everything else.

</details>
