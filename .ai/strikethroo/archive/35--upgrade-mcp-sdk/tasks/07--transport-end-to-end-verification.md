---
id: 7
group: "verification"
dependencies: [6]
status: "completed"
created: 2026-04-19
skills:
  - e2e-testing
  - drupal-backend
---
# End-to-end transport verification (HTTP `/_mcp` + Drush STDIO)

## Objective

Prove the upgraded module still negotiates MCP correctly over both transports against a real client. A passing unit/static-analysis suite is necessary but not sufficient: DTO serialization and transport framing are not covered by the automated tests and are the highest-leverage places for silent breakage in a 0.1 → 0.4 jump.

## Skills Required

- `e2e-testing` — the verification is black-box protocol testing with a real MCP client.
- `drupal-backend` — the HTTP path runs through Drupal's router/controller; the STDIO path runs through Drush. Both need a working site bootstrap.

## Acceptance Criteria

- [ ] Against `http://<site>/_mcp`, MCP Inspector (`@modelcontextprotocol/inspector`) completes `initialize`, returns a `tools/list` that includes the shipped example tools (`EchoTool`, `ContentLookupTool`), and invokes at least one of them via `tools/call` with a well-formed `CallToolResult` on the wire.
- [ ] The `initialize` response reports a protocol version that matches what `mcp/sdk ^0.4.0` is expected to negotiate. Record the version in the execution summary.
- [ ] Via `vendor/bin/drush mcp:server` (or whatever Drush command the rewritten `McpServerCommands` exposes — this may have been renamed by the rewrite; use the current command name), sending framed `initialize` then `tools/list` on stdin yields framed JSON-RPC responses on stdout and a clean session termination.
- [ ] The request/response JSON for both transports is captured (at least the `initialize` and `tools/list` exchanges) and archived in the execution summary.
- [ ] OAuth2 per-tool flows are explicitly NOT exercised in this verification — this is deferred per the plan's verification scope.

## Technical Requirements

- All commands run against the live DDEV/Drupal site at `/var/www/html`.
- MCP Inspector is the designated HTTP client. If it cannot be installed in the current environment, document that as a blocker — do not substitute another client without surfacing the change.
- The STDIO verification is done by piping framed JSON-RPC into `drush mcp:server` and capturing stdout. Length-prefixed framing per the MCP STDIO spec must be used.
- If either transport fails, diagnose the failure and file the fix either back into tasks 2/3/4 (if the cause is a call-site bug) or task 1 (if the cause is a migration-map error). Do not land this task until both transports pass.

## Input Dependencies

- Task 6: the automated suite is green. A red unit suite on top of a red transport makes diagnosis noisy.

## Output Artifacts

- Captured request/response JSON transcripts from both transports (attached to the execution summary or stored under `web/modules/contrib/mcp_server/.ai/task-manager/plans/35--upgrade-mcp-sdk/verification/` as `http-transcript.json` and `stdio-transcript.json`).
- Any additional call-site fixes needed to make the transports pass (these are back-pressured into the appropriate module file, not added as new abstractions).

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### HTTP verification

1. Ensure the site is serving. From `/var/www/html`: `vendor/bin/drush cache:rebuild`.
2. Launch MCP Inspector pointing at `http://<site>/_mcp`. If the inspector is not installed, install it per its documentation.
3. Drive: `initialize` → `tools/list` → `tools/call` with a minimal `EchoTool` invocation.
4. Capture the raw JSON for each exchange and save it to the verification directory above.

### STDIO verification

1. Identify the Drush command exposing the STDIO transport by reading the current `McpServerCommands`. The archive documents it as `drush mcp:server`; if the rewrite renamed it, use the current name.
2. Construct framed `initialize` and `tools/list` JSON-RPC payloads per the MCP STDIO spec (length prefix + JSON body).
3. Pipe them into the Drush command and capture stdout.
4. Confirm the `initialize` response is well-formed, the `tools/list` response enumerates the example tools, and the session ends without error.
5. Save the captured framed exchange to the verification directory.

### What to avoid

- Do not skip either transport. HTTP and STDIO exercise different code paths (`StreamableHttpTransport` vs `StdioTransport`, sessionful vs sessionless framing). A green HTTP check does not imply a green STDIO check.
- Do not weaken the check to "does the command start" — the checks are "does it complete a conversation". Starting without crashing is a much weaker guarantee than completing `initialize` + `tools/list`.
- Do not substitute a hand-rolled HTTP client for the Inspector without surfacing the substitution as a blocker; the plan specifically designated the Inspector.

</details>
