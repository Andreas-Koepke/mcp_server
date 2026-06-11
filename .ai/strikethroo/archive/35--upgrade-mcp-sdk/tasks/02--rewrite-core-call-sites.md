---
id: 2
group: "call-site-rewrite"
dependencies: [1]
status: "completed"
created: 2026-04-19
skills:
  - php
  - drupal-backend
---
# Rewrite `mcp/sdk` call sites in core `src/`

## Objective

Bring every `mcp/sdk` consumer under `web/modules/contrib/mcp_server/src/` onto the 0.4 surface using the migration map from task 1. No compatibility shims, no adapter classes, no dual-version branches. Code that no longer has an equivalent is rewritten to the new equivalent; behaviors that no longer exist are removed.

## Skills Required

- `php` — the rewrite is PHP 8.3 with strict types; many changes are namespace moves and signature updates.
- `drupal-backend` — several consumers are Drupal services (`McpServerFactory`, controller, Drush command, session store) and must keep their Drupal contracts intact.

## Acceptance Criteria

- [ ] All files under `web/modules/contrib/mcp_server/src/` that import `Mcp\...` compile and autoload against the installed 0.4 package.
- [ ] `CustomCallToolHandler` still bypasses SDK dispatch by implementing `RequestHandlerInterface` directly and returns a `CallToolResult` shape that matches what the 0.4 dispatcher expects (the migration map documents the expected shape).
- [ ] `DatabaseSessionStore` conforms to the 0.4 `SessionStoreInterface` / `SessionInterface` contracts; any storage-format changes required by 0.4 are applied.
- [ ] `McpServerFactory` constructs `Mcp\Server` / `Mcp\Server\Builder` using the 0.4 API surface with no deprecated constructor arguments.
- [ ] `McpServerController` drives the HTTP `/_mcp` endpoint against the 0.4 `StreamableHttpTransport` (or its 0.4 equivalent named in the migration map).
- [ ] `McpServerCommands` drives the Drush STDIO transport against the 0.4 `StdioTransport` (or its 0.4 equivalent).
- [ ] `ToolPluginInterface`, `ClientGatewayAwareInterface`, and `McpToolSamplingTrait` expose types from the 0.4 SDK; tool authors writing new `#[Tool]` plugins have a single, self-consistent signature to target.
- [ ] `PromptConfigLoader`, `ChainedCompletionProvider`, and `PluginProviderAdapter` use the 0.4 `Mcp\Capability\Registry\...` and `Mcp\Capability\Completion\ProviderInterface` contracts (or their 0.4 equivalents).
- [ ] No file uses `eval()` or runtime string-generated code, per `AGENTS.md`.
- [ ] No `@phpstan-ignore`, `@phpcs:ignore`, or equivalent suppressions are added as part of this rewrite.

## Technical Requirements

- Target the 0.4 surface exactly as recorded in `migration-map.md` from task 1. Do not speculate about the surface; if the map is wrong, update the map and the rewrite together.
- Preserve all Drupal integration points (service definitions in `mcp_server.services.yml`, plugin discovery, Drush command signatures).
- Keep existing architectural choices — notably the deliberate bypass of SDK dispatch in `CustomCallToolHandler`. Do not fold the custom handler back onto the SDK dispatcher.
- Do not introduce new abstractions solely to smooth the version jump (no "ToolCallAdapter", no "SdkBridgeInterface").

## Input Dependencies

- Task 1: the bumped `composer.json`, the resolved `vendor/mcp/sdk/`, and `migration-map.md`.

## Output Artifacts

- Rewritten files under `web/modules/contrib/mcp_server/src/`.
- No new files unless the migration map explicitly requires adopting a new SDK contract that does not map 1:1 to an existing class in this module.

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### Files in scope (from the import survey in task 1)

1. `src/McpServerFactory.php` — server construction.
2. `src/Controller/McpServerController.php` — HTTP transport.
3. `src/Commands/McpServerCommands.php` — Drush STDIO transport.
4. `src/Handler/CustomCallToolHandler.php` — custom `tools/call` handler bypassing SDK dispatch.
5. `src/Session/DatabaseSessionStore.php` — session persistence.
6. `src/Plugin/ToolPluginInterface.php` — tool plugin contract.
7. `src/ClientGatewayAwareInterface.php` — client-gateway-aware contract.
8. `src/Traits/McpToolSamplingTrait.php` — sampling helper.
9. `src/Capability/Loader/PromptConfigLoader.php` — prompt registration loader.
10. `src/Capability/Loader/ChainedCompletionProvider.php` — completion provider chain.
11. `src/Capability/Loader/PluginProviderAdapter.php` — completion provider plugin adapter.

### Recommended sequencing within the task

1. Start with server construction (`McpServerFactory`) and transports (`McpServerController`, `McpServerCommands`). These expose the broadest surface and surface most rename/move errors quickly.
2. Then `CustomCallToolHandler` + `DatabaseSessionStore` — the contracts the SDK dispatcher and session loop assume.
3. Then the plugin-facing contracts (`ToolPluginInterface`, `ClientGatewayAwareInterface`, `McpToolSamplingTrait`). Changes here cascade into sub-modules, so land them before tasks 3 and 4 begin.
4. Finally the capability loaders and completion provider plumbing.

### Validation within this task

Run from `/var/www/html`:
- `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/` — should pass. If it does not, fix the rewrite, not the static analysis configuration.
- `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/src/` — should pass.
- `vendor/bin/drush cache:rebuild` — should not emit plugin-discovery errors for `#[Tool]` or completion providers. This catches contract mismatches that compile but fail at runtime.

Task 6 runs the full verification suite; this inner validation is a smoke check so this task does not hand broken code to tasks 3/4.

### What to avoid

- Do not modify `modules/mcp_server_tool_bridge/` or `modules/mcp_server_examples/` in this task (those are tasks 3 and 4).
- Do not modify files under `references/sdk/` (that is task 5).
- Do not regenerate lockfiles or edit `composer.json` (that was task 1).

</details>
