---
id: 6
group: "documentation"
dependencies: [2, 3, 4]
status: "completed"
created: "2026-04-15"
skills:
  - technical-writing
---
# Update Documentation for Bridge Extraction

## Objective
Update all documentation files to reflect the new submodule structure, the removal of Tool API coupling from core, and the bridge's incubation status.

## Skills Required
- technical-writing: Clear technical documentation, architecture references, Markdown

## Acceptance Criteria
- [ ] `references/tools/index.md` rewritten: `ToolApi` lives in bridge, `#[Tool]` attribute + `ToolPluginInterface` stay in core
- [ ] `references/sdk/index.md` updated: no references to `McpBridgeService` tool methods or old factory flow if stale
- [ ] Root `AGENTS.md` updated: architecture reference mentions `mcp_server_tool_bridge`, no wording claiming `drupal/tool` is a core dependency
- [ ] Root `README.md` (if it exists) updated with a "Modules" section listing `mcp_server`, `mcp_server_tool_bridge` with one-liners

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `references/tools/index.md`: Explain that `ToolApi` plugin and `McpToolConfig` entity now live in `mcp_server_tool_bridge`. The `#[Tool]` attribute, `ToolPluginInterface`, and `ToolPluginManager` remain in core. The deriver pattern (`McpToolConfigDeriver`) emits one plugin per enabled config entity.
- `AGENTS.md`: Update the "Architecture Reference" section. Where it says "when working with tool system", reference the bridge submodule. Update build/test commands to include the bridge test path.
- Do NOT create new documentation files beyond what's specified (bridge README is created in task 1).

## Input Dependencies
- Tasks 2, 3, 4: All relocations complete so documentation reflects final state

## Output Artifacts
- Updated `references/tools/index.md`
- Updated `references/sdk/index.md` (if changes needed)
- Updated root `AGENTS.md`
- Updated root `README.md` (if it exists)

## Implementation Notes
<details>

### Files to update

#### 1. `references/tools/index.md`
Read the current content. Key changes:
- `ToolApi` is now at `Drupal\mcp_server_tool_bridge\Plugin\Tool\ToolApi`
- `McpToolConfig` is now at `Drupal\mcp_server_tool_bridge\Entity\McpToolConfig`
- New deriver: `McpToolConfigDeriver` at `Drupal\mcp_server_tool_bridge\Plugin\Derivative\McpToolConfigDeriver`
- Keep sections about `#[Tool]` attribute (still in core)
- Keep sections about `ToolPluginInterface` (still in core)
- Explain the deriver pattern: one derivative per enabled McpToolConfig entity
- Note: McpToolConfig no longer has OAuth fields — that's a phase 4 concern

#### 2. `references/sdk/index.md`
Read current content. If it references:
- `McpBridgeService::getEnabledTools()` or `::executeMcpTool()` → update to note these are removed; tool discovery now goes through `ToolPluginManager::getDefinitions()` with the deriver
- Old factory Tool API special-casing → update to note the factory iterates generic plugin manager

#### 3. Root `AGENTS.md`
- In the "Architecture Reference" section, add a paragraph about `mcp_server_tool_bridge`
- Update the "when working with the tool system" reference to point at bridge module paths
- Remove any mention of `drupal/tool` as a core dependency
- Add bridge test command: `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/`

#### 4. Root `README.md`
If it exists, add a "Modules" section:
```markdown
## Modules

- **mcp_server**: Core MCP protocol runtime.
- **mcp_server_tool_bridge** *(incubating)*: Bridges Drupal Tool API tools into MCP via `McpToolConfig` config entities.
```

</details>
