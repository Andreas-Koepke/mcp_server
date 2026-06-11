---
id: 5
group: "documentation"
dependencies: [2, 3, 4]
status: "completed"
created: 2026-04-29
skills:
  - markdown
---

# Update Documentation for Typed Plugin Definitions

## Objective

Update the in-repo documentation to reflect the typed-definition contract:
no more `ToolRegistration`, no more `getRegistration()`, and a single
typed `*Definition` object per plugin type that flows from attribute
discovery through the deriver, plugin manager, plugin base, and
`McpServerFactory`.

## Skills Required

- **markdown**: editing existing reference docs and `AGENTS.md` while
  preserving the project's documentation style and cross-link structure.

## Acceptance Criteria

- [ ] `references/tools/index.md` (or whichever file under
      `references/tools/` describes the tool plugin contract) describes
      the `ToolDefinition` typed object, its properties, and the deriver's
      use of `withDerivative()`. References to `ToolRegistration` and
      `getRegistration()` are removed or replaced.
- [ ] `references/sdk/index.md` (or the appropriate file under
      `references/sdk/`) gains a short section explaining how the typed
      definition flows from attribute discovery to
      `Mcp\Server\Builder::addTool()` inside
      `McpServerFactory::registerTools()`.
- [ ] `AGENTS.md` (the "Tool system" guidance bullet) points at
      `ToolDefinition` instead of `ToolRegistration`/`getRegistration()`.
- [ ] References under `references/resources/`, `references/prompts/`, and
      `references/notifications/` no longer document array-keyed plugin
      definitions where they previously did. Replace illustrative array
      examples with typed property reads (`$definition->label`, etc.).
- [ ] No file under `references/` or `AGENTS.md` mentions the deleted
      `ToolRegistration` symbol, the deleted methods
      `ToolPluginInterface::getRegistration()`,
      `ToolPluginManager::getRegistrations()`, or
      `ToolPluginManager::getTool()`.
- [ ] `grep -rn "ToolRegistration\|getRegistration\|getRegistrations\|getTool("
      web/modules/contrib/mcp_server/references
      web/modules/contrib/mcp_server/AGENTS.md
      web/modules/contrib/mcp_server/CLAUDE.md
      web/modules/contrib/mcp_server/README.md` returns zero results.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Documentation must reflect the actual code shipped in tasks 1–4. Read
  those files as the source of truth before writing.
- Keep the existing tone, style, and cross-link conventions of the
  reference docs. Don't restructure unrelated sections.
- Don't add forward-looking statements about not-yet-implemented features.

## Input Dependencies

- Task 2 (Tool migration) — final source of truth for `ToolDefinition`
  consumers.
- Task 3 (Resource migrations) — final source of truth for
  `ResourceProviderDefinition` and `ResourceTemplateProviderDefinition`.
- Task 4 (Notification + Completion migrations) — final source of truth
  for `NotificationDefinition` and
  `PromptArgumentCompletionProviderDefinition`.

## Output Artifacts

- Updated reference docs under `references/`.
- Updated `AGENTS.md` Tool-system bullet.

## Implementation Notes

<details>
<summary>Detailed implementation guide</summary>

### Files to inspect/edit

```bash
# Locate the relevant docs in this repo:
ls web/modules/contrib/mcp_server/references/
# Expect at least: tools/, sdk/, resources/, prompts/, notifications/, auth/

# Files most likely to need edits:
#  - references/tools/index.md (and maybe a sub-file for derivers)
#  - references/sdk/index.md
#  - references/resources/index.md
#  - references/prompts/index.md
#  - references/notifications/index.md
#  - AGENTS.md (top-level "Tool system" bullet)
```

### Tool docs

Replace any section that describes the `ToolRegistration` DTO with a
description of `Drupal\mcp_server\Definition\ToolDefinition`. For each
property, show the typed read pattern, e.g.:

```php
$definition = $manager->getDefinition('echo');
$definition->label;        // TranslatableMarkup
$definition->inputSchema;  // array
$definition->destructive;  // bool
```

For derivers, document the `withDerivative()` immutable copy helper:

```php
$base->withDerivative(
  derivativeId: $id,
  toolId: $tool_id,
  mcpToolConfigId: $id,
  description: $description,
  inputSchema: $schema,
  destructive: $is_destructive,
);
```

### SDK docs

In `references/sdk/index.md`, add a short paragraph titled
"Typed definition flow" that traces:

1. `#[Tool]` attribute → typed `ToolDefinition` via `AttributeBase::get()`
   override.
2. `ToolPluginManager::getDefinitions()` → returns
   `iterable<string, ToolDefinition>`.
3. `McpServerFactory::registerTools()` reads typed properties and calls
   `Mcp\Server\Builder::addTool(...)`.

### Resource / Prompt / Notification docs

Wherever an array example like `$definition['label']` shows up, replace
with `$definition->label`. Keep the surrounding prose intact.

### AGENTS.md bullet

The current "Tool system" bullet mentions array-shaped plugin
definitions and the registration DTO. Update to:

```
**When** working with the tool system — the `#[Tool]` attribute, the
typed `ToolDefinition` object it produces, the `ToolPluginInterface`
contract, the `ToolPluginManager` (which yields `ToolDefinition`
instances), or derivers that emit `ToolDefinition` clones via
`withDerivative()` — these live in core (`mcp_server`). The
`drupal/tool` bridge (`ToolApi` plugin, `McpToolConfig` entity,
`McpToolConfigDeriver`) lives in the `mcp_server_tool_bridge` submodule
at `modules/mcp_server_tool_bridge/`; core has no dependency on
`drupal/tool`. **Then** read [references/tools/index.md](references/tools/index.md).
```

(Adjust phrasing to match the file's existing style — be conservative.)

### Verification

```bash
cd /var/www/html

# No mention of removed symbols anywhere in docs:
grep -rn "ToolRegistration\|getRegistration\|getRegistrations\|getTool(" \
  web/modules/contrib/mcp_server/references \
  web/modules/contrib/mcp_server/AGENTS.md \
  web/modules/contrib/mcp_server/CLAUDE.md \
  web/modules/contrib/mcp_server/README.md \
  2>/dev/null || echo "no matches — good"
```

</details>
