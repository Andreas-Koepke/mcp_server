---
id: 4
group: "call-site-rewrite"
dependencies: [1, 2]
status: "completed"
created: 2026-04-19
skills:
  - php
  - drupal-backend
---
# Rewrite `mcp/sdk` call sites in `mcp_server_examples`

## Objective

Bring every `mcp/sdk` consumer under `web/modules/contrib/mcp_server/modules/mcp_server_examples/` onto the 0.4 surface, following the migration map from task 1 and the rewritten core contracts from task 2.

## Skills Required

- `php` — rewrite is direct symbol moves and signature updates.
- `drupal-backend` — the example tools are `#[Tool]` plugins and must keep their plugin discovery and service wiring intact.

## Acceptance Criteria

- [ ] `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php` compiles and runs against the rewritten `ToolPluginInterface` from task 2 and 0.4 SDK DTOs (`CallToolResult`, content types).
- [ ] `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php` compiles and runs against the rewritten `ToolPluginInterface` from task 2 and 0.4 SDK DTOs.
- [ ] The plugins are discovered by `drush cache:rebuild` without warnings or errors.
- [ ] `phpstan` and `phpcs` pass for `modules/mcp_server_examples/` with no new suppressions.
- [ ] `grep '^use Mcp\\' modules/mcp_server_examples/` lists only 0.4 symbols per the migration map.

## Technical Requirements

- Keep the example tools' behaviors intact: `EchoTool` still echoes, `ContentLookupTool` still looks up content by the same input shape. This task is a version upgrade, not a feature change.
- Do not introduce new example tools or rename existing ones.
- Completion providers that live in this sub-module (`EntityQueryCompletionProvider`, `StaticListCompletionProvider`) must implement the 0.4 `Mcp\Capability\Completion\ProviderInterface` (or its 0.4 equivalent), if those files import any SDK symbol. Check with Grep; the current import survey suggests they do not, but verify after the rewrite.

## Input Dependencies

- Task 1: `migration-map.md` and resolved 0.4 SDK in `vendor/`.
- Task 2: rewritten `ToolPluginInterface` and related core contracts.

## Output Artifacts

- Rewritten `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php`.
- Rewritten `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php`.
- Any additional rewrites that surface when running the validation Grep below.

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### Files in scope (from the import survey)

1. `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php`
2. `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php`

### Validation within this task

From `/var/www/html`:
- `vendor/bin/drush cache:rebuild` — must complete without plugin-discovery errors for the example tools.
- `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_examples/` — must pass.
- `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/` — must pass.

Grep check before declaring done:
```
rg -n '^use Mcp\\' web/modules/contrib/mcp_server/modules/mcp_server_examples
```

### What to avoid

- Do not change the example tools' public input/output shapes.
- Do not touch core `src/` (task 2) or the tool bridge (task 3).

</details>
