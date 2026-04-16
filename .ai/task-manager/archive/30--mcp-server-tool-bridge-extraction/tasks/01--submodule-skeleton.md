---
id: 1
group: "submodule-scaffold"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create mcp_server_tool_bridge Submodule Skeleton

## Objective
Establish a self-contained Drupal submodule at `modules/mcp_server_tool_bridge/` with correct metadata, composer boundary, and directory layout for eventual spin-out.

## Skills Required
- drupal-backend: Drupal module structure, info.yml, composer.json, service definitions

## Acceptance Criteria
- [ ] `modules/mcp_server_tool_bridge/mcp_server_tool_bridge.info.yml` exists with correct dependencies (`mcp_server:mcp_server`, `tool:tool`)
- [ ] `modules/mcp_server_tool_bridge/composer.json` declares `drupal/tool` requirement and PSR-4 autoload for `Drupal\mcp_server_tool_bridge\`
- [ ] `modules/mcp_server_tool_bridge/mcp_server_tool_bridge.module` stub exists (empty or with file-level docblock only)
- [ ] Directory structure created: `src/Entity/`, `src/Form/`, `src/Controller/`, `src/Plugin/Tool/`, `src/Plugin/Derivative/`, `config/schema/`, `tests/src/Kernel/`
- [ ] `modules/mcp_server_tool_bridge/README.md` documents incubation status, purpose, eventual spin-out target, and `McpToolConfig` data shape

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `info.yml` must use `package: Custom` (match parent), `core_version_requirement: ^10 || ^11`
- Dependencies: `mcp_server:mcp_server` and `tool:tool` only — no `simple_oauth` dependency
- `composer.json` must declare `"drupal/tool": "^1"` as a requirement (adjust version constraint to match what the parent currently uses)
- PSR-4 namespace root: `Drupal\\mcp_server_tool_bridge\\` → `src/`

## Input Dependencies
None — this is the first task.

## Output Artifacts
- Complete submodule directory at `modules/mcp_server_tool_bridge/` ready to receive relocated PHP classes and config files.

## Implementation Notes
<details>

### Step-by-step

1. **Create directory**: `modules/mcp_server_tool_bridge/`

2. **Create `mcp_server_tool_bridge.info.yml`**:
   ```yaml
   name: 'MCP Server Tool Bridge'
   type: module
   description: 'Bridges Drupal Tool API tools into the MCP protocol via McpToolConfig entities.'
   package: Custom
   core_version_requirement: ^10 || ^11
   dependencies:
     - mcp_server:mcp_server
     - tool:tool
   ```

3. **Create `composer.json`**:
   ```json
   {
     "name": "drupal/mcp_server_tool_bridge",
     "type": "drupal-module",
     "description": "Bridges Drupal Tool API tools into the MCP protocol.",
     "require": {
       "drupal/tool": "^1"
     },
     "autoload": {
       "psr-4": {
         "Drupal\\mcp_server_tool_bridge\\": "src/"
       }
     }
   }
   ```

4. **Create `mcp_server_tool_bridge.module`**: Just the `<?php` open tag and a file-level docblock.

5. **Create all subdirectories** under `src/` and `config/schema/` and `tests/src/Kernel/`.

6. **Create `README.md`**: Document:
   - The module bridges `drupal/tool` into MCP via `McpToolConfig` config entities.
   - Incubation status: ships in-tree under `modules/mcp_server_tool_bridge/`.
   - Eventual spin-out to `drupal/mcp_server_tool_bridge` via `git subtree split`.
   - `McpToolConfig` data shape: `id`, `mcp_tool_name`, `tool_id`, `description`, `status`.
   - The bridge may only consume core's published interfaces/attributes: `ToolPluginInterface`, `#[Tool]`, `ToolPluginManager`.

</details>
