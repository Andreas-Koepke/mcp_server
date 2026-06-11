---
id: 1
group: "dependency-audit"
dependencies: []
status: "completed"
created: 2026-04-19
skills:
  - composer
  - php
---
# Bump `mcp/sdk` to `^0.4.0` and produce the upstream migration map

## Objective

Move the root `composer.json` constraint for `mcp/sdk` from `^0.1.0` to `^0.4.0`, resolve the lockfile against the site's real dependency graph, and produce a concrete migration map from the 0.1 surface this module uses to the 0.4 surface the installed package actually ships. The map is the input for every downstream call-site rewrite task.

## Skills Required

- `composer` — resolve the package graph, inspect `composer show` / `composer why`, review lockfile deltas.
- `php` — read the installed `mcp/sdk` source in `vendor/mcp/sdk/` to verify signatures, namespaces, and DTO shapes.

## Acceptance Criteria

- [ ] `web/modules/contrib/mcp_server/composer.json` declares `"mcp/sdk": "^0.4.0"`.
- [ ] `composer update mcp/sdk --with-all-dependencies` run from `/var/www/html` resolves successfully; `composer show mcp/sdk` reports an installed version satisfying `^0.4.0`.
- [ ] `composer.lock` diff has been reviewed; no unrelated package silently downgraded. Any unexpected change is documented in the migration map.
- [ ] A migration-map memo is written to `web/modules/contrib/mcp_server/.ai/task-manager/plans/35--upgrade-mcp-sdk/migration-map.md`. The memo enumerates, for every SDK symbol imported by this module today, one of: "unchanged", "renamed to X", "moved to namespace Y", "signature changed: …", "removed — replacement is …", "semantic change: …". The input symbol list is the set of `use Mcp\...` imports across the 22 matches already identified in the module (see Implementation Notes).
- [ ] The memo also records: (a) whether `RequestHandlerInterface` contract or dispatcher invariants changed between 0.1 and 0.4, since `CustomCallToolHandler` bypasses SDK dispatch and is load-bearing; (b) whether `SessionStoreInterface` / `SessionInterface` contracts changed; (c) whether DTO serialization of `CallToolRequest` / `CallToolResult` / `TextContent` / JSON-RPC envelopes changed on the wire.
- [ ] The memo is structured so downstream tasks 2–4 can look up the fate of a specific symbol in O(1).

## Technical Requirements

- Run all composer commands from `/var/www/html` (the site root), not from the module directory.
- The installed SDK source lives under `/var/www/html/vendor/mcp/sdk/` after the update. Read it directly; do not rely on the upstream GitHub for ground truth if the installed code differs.
- The upstream changelog and tags for 0.2.0, 0.3.0, 0.4.0 at <https://github.com/modelcontextprotocol/php-sdk> provide the narrative for *why* things changed; the installed `vendor/` tree provides ground truth for *what* is present.
- Do NOT attempt any call-site rewrites in this task. This task produces knowledge only.

## Input Dependencies

None.

## Output Artifacts

- Updated `web/modules/contrib/mcp_server/composer.json`.
- Updated `composer.lock` (at `/var/www/html/composer.lock`).
- New `web/modules/contrib/mcp_server/.ai/task-manager/plans/35--upgrade-mcp-sdk/migration-map.md`.

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### Step-by-step

1. **Confirm the current state.** From `/var/www/html`:
   - `composer show mcp/sdk` → record the installed 0.1.x version.
   - `grep -n '"mcp/sdk"' web/modules/contrib/mcp_server/composer.json` → confirm current constraint is `^0.1.0`.

2. **Bump the constraint.** Edit `web/modules/contrib/mcp_server/composer.json` and change the `require` entry for `mcp/sdk` from `^0.1.0` to `^0.4.0`.

3. **Resolve.** From `/var/www/html`:
   ```
   composer update mcp/sdk --with-all-dependencies
   ```
   If resolution fails, inspect the conflict and document it in the migration map under a "Blockers" section — do not relax `minimum-stability` or add dependency overrides without surfacing the problem. Do not update unrelated packages.

4. **Lockfile review.** Run `git diff -- composer.lock` and list every package whose version changed. `mcp/sdk` must change. Anything else that changed (transitive deps) should be understood and either judged benign or documented as unexpected in the migration map.

5. **Enumerate the import surface.** The files importing `Mcp\...` that live outside `.ai/task-manager/archive/` are:
   - `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php`
   - `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php`
   - `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`
   - `modules/mcp_server_tool_bridge/tests/src/Kernel/CustomCallToolHandlerTest.php`
   - `src/McpServerFactory.php`
   - `src/Capability/Loader/PromptConfigLoader.php`
   - `src/Capability/Loader/PluginProviderAdapter.php`
   - `src/Capability/Loader/ChainedCompletionProvider.php`
   - `src/Handler/CustomCallToolHandler.php`
   - `src/Commands/McpServerCommands.php`
   - `src/Controller/McpServerController.php`
   - `src/Plugin/ToolPluginInterface.php`
   - `src/Traits/McpToolSamplingTrait.php`
   - `src/Session/DatabaseSessionStore.php`
   - `src/ClientGatewayAwareInterface.php`

   For each file, list each `use Mcp\...` symbol and record its fate under 0.4 in the migration map.

6. **Read the upstream source.** Focus areas for 0.4 diffs:
   - `Mcp\Server`, `Mcp\Server\Builder` construction surface.
   - `Mcp\Server\Transport\StreamableHttpTransport` and `Mcp\Server\Transport\StdioTransport` — constructors, run methods.
   - `Mcp\Server\Session\SessionStoreInterface`, `SessionInterface` — methods and contracts.
   - `Mcp\Server\RequestHandlerInterface`, `ClientGateway`, dispatcher internals.
   - `Mcp\Schema\Request\CallToolRequest`, `Mcp\Schema\Result\CallToolResult`, `Mcp\Schema\Content\TextContent` and all other content types.
   - JSON-RPC envelopes under `Mcp\Schema\JsonRpc\...`.
   - `Mcp\Capability\Registry\RegistryInterface`, `Mcp\Capability\Registry\Loader\LoaderInterface`.
   - `Mcp\Schema\Prompt`, `PromptArgument`.
   - `Mcp\Capability\Completion\ProviderInterface`.

7. **Write the migration map.** Structure suggestion (markdown):
   ```
   # mcp/sdk 0.1 → 0.4 migration map

   Installed version: <x.y.z>

   ## Symbols (alphabetical by 0.1 FQCN)

   ### `Mcp\Server\Builder`
   - Status: unchanged | renamed | moved | signature-changed | removed
   - 0.4 equivalent: `Mcp\...`
   - Notes: ...

   ... (one entry per symbol in the import surface above)

   ## Contract changes

   ### RequestHandlerInterface
   - ...

   ### SessionStoreInterface / SessionInterface
   - ...

   ### DTO wire format
   - CallToolRequest: ...
   - CallToolResult: ...

   ## Lockfile notes
   - Unexpected changes: ...

   ## Blockers (if any)
   - ...
   ```

### What to avoid

- Do not edit any PHP source in this task. All rewrites happen in tasks 2–4.
- Do not suppress `phpstan` / `phpcs` errors that surface after the bump — those errors are input to tasks 2–4 and must remain visible.
- Do not commit placeholder shims to make the build compile. If the module won't even autoload after the bump, that is expected until the rewrites land; record it in the migration map if useful but do not patch it here.

</details>
