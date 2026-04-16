---
id: 9
group: "documentation"
dependencies: [5, 6, 7]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Update Reference Documentation for Phase 1 Changes

## Objective
Update reference documentation to reflect the bridge removal, new authorization event, tool registration contract, and notification stub. Create new notification reference doc.

## Skills Required
- drupal-backend: Understanding of the architectural changes to document accurately

## Acceptance Criteria
- [ ] `references/sdk/index.md` — "Factory walkthrough" section rewritten to describe plugin-manager iteration and entity-type-manager prompt loading; no mentions of `McpBridgeService` or `McpResourceBridgeService`
- [ ] `references/auth/index.md` — top section introduces `McpAuthorizeCallEvent`, `McpOperationDescriptor`, `McpAuthorizationDeniedException`; notes temporary in-core subscriber with service id `mcp_server.authorize.oauth_scope_subscriber`; marks phase 4 extraction
- [ ] `references/tools/index.md` — documents `ToolPluginInterface::getRegistrations()` and `ToolRegistration` DTO; shows `ToolApi` as canonical multi-tool example
- [ ] `references/notifications/index.md` — new file documenting the stub plugin type (attribute, interface, base, manager); states phase 1 ships contract only
- [ ] `AGENTS.md` — dependencies section updated to reflect core's empty dependency list; one-line pointer to `references/auth/index.md` added under auth section

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Read all existing reference docs before modifying to understand current structure
- Ensure documentation is accurate to the code changes made in tasks 1–7

## Input Dependencies
- Task 5: CustomCallToolHandler refactoring (for auth event documentation)
- Task 6: Bridge deletion, factory/loader refactoring (for SDK and tool docs)
- Task 7: OAuthScopeEnforcementSubscriber (for auth documentation)

## Output Artifacts
- `references/sdk/index.md` (modified)
- `references/auth/index.md` (modified)
- `references/tools/index.md` (modified)
- `references/notifications/index.md` (new)
- `AGENTS.md` (modified)

## Implementation Notes

<details>

### references/sdk/index.md

Find the "Factory walkthrough" section (or equivalent). Rewrite to show:
- `McpServerFactory` now takes plugin managers directly
- Tool registration via `ToolPluginManager::getRegistrations()` → `$builder->addTool()`
- Resource registration via `ResourceTemplateManager` directly
- Prompt loading via `EntityTypeManagerInterface` → `McpPromptConfig` entities
- Notification manager iteration (empty in phase 1)
- Remove ALL mentions of `McpBridgeService` and `McpResourceBridgeService`

### references/auth/index.md

Add/rewrite the top section to introduce:
- `McpAuthorizeCallEvent` — the single extension point for per-call authorization
- `McpOperationDescriptor` — read-only DTO carrying operation metadata
- `McpAuthorizationDeniedException` — exception with HTTP status hint
- Event dispatch flow: handler builds descriptor → dispatches event → checks denial
- Temporary subscriber: `mcp_server.authorize.oauth_scope_subscriber` enforces `McpToolConfig` scopes
- Phase 4 note: subscriber moves to `mcp_server_oauth`

### references/tools/index.md

Add section documenting:
- `ToolRegistration` DTO fields: `mcpName`, `description`, `inputSchema`, `pluginId`, `configEntity`
- `ToolPluginInterface::getRegistrations()` contract
- `ToolPluginBase` default implementation (single registration from attribute)
- `ToolPluginManager::getRegistrations()` aggregation with deduplication
- `ToolApi` as canonical example of a multi-tool plugin using `getRegistrations()`

### references/notifications/index.md (new)

Create with structure:
- Title: "Notification Plugin Type"
- Overview: stub plugin type shipped in phase 1 to claim API surface
- Files: Attribute, Interface, Base, Manager
- Service: `plugin.manager.mcp_server.notification`
- Status: "Phase 1 ships the contract only. No concrete notification providers exist."
- Plugin directory: `Plugin/Notification` (currently empty)

### AGENTS.md

- Update any "dependencies" or "installation" statements to note that `mcp_server` has no module dependencies beyond Drupal core
- Under the auth reference section, add: "**When** working with authentication — per-tool authorization events, OAuth scope enforcement, ... **then** read [references/auth/index.md](references/auth/index.md)."
- Keep changes minimal — only update what's factually changed

</details>
