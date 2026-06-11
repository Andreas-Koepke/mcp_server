---
id: 5
group: "documentation"
dependencies: [2, 3, 4]
status: "completed"
created: 2026-04-19
skills:
  - technical-writing
  - php
---
# Refresh `references/sdk/*.md` against the rewritten 0.4 call sites

## Objective

Resynchronize the assistant-facing reference documentation under `web/modules/contrib/mcp_server/references/sdk/` with the SDK actually in use after the 0.4 upgrade. Every class name, namespace, method reference, and integration narrative must match the rewritten call sites.

## Skills Required

- `technical-writing` — the files are narrative reference docs; structure and clarity matter.
- `php` — the rewrite is grounded in the rewritten PHP code and the installed `vendor/mcp/sdk/` source. Writing without reading both will produce drift.

## Acceptance Criteria

- [ ] Every file under `web/modules/contrib/mcp_server/references/sdk/` has been read against the rewritten call sites from tasks 2–4 and the installed 0.4 `vendor/mcp/sdk/` source, and updated where the prose no longer matches reality.
- [ ] No prose references classes, namespaces, methods, or behaviors that are 0.1-only. Stale sections are removed, not annotated "was X, now Y".
- [ ] Every `Mcp\...` class name, namespace, and method reference appearing in prose resolves to a symbol present in the installed 0.4 SDK.
- [ ] If the top-level `web/modules/contrib/mcp_server/AGENTS.md` "When working with how the MCP server is built…" pointer list references any file that has been renamed, removed, or whose scope has materially changed, `AGENTS.md` is updated. Otherwise it is left alone.
- [ ] No other documentation (site `AGENTS.md`, sub-module `AGENTS.md` files, `README.md` files) is edited unless the audit during this task explicitly surfaces a drift; any such edit is justified in the commit message.

## Technical Requirements

- Read the rewritten call sites from tasks 2–4 for the canonical names and signatures. Do not rely on memory.
- Read the installed `vendor/mcp/sdk/` source as the authoritative source for symbol existence.
- Do not invent behaviors. If a 0.4 SDK capability isn't used by this module, do not document it.
- Preserve the existing document structure (`index.md`, `sdk-classes.md`, `server-lifecycle.md`, `session-persistence.md`, `tool-dispatch.md`, `prompt-registration.md`, `client-sampling.md`). Do not reorganize folders.

## Input Dependencies

- Task 2: rewritten core call sites.
- Task 3: rewritten tool-bridge call sites.
- Task 4: rewritten example call sites.

## Output Artifacts

- Updated files under `web/modules/contrib/mcp_server/references/sdk/`.
- Possibly an updated `web/modules/contrib/mcp_server/AGENTS.md` (only if the pointer list is affected).

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### Files in scope

All files under `web/modules/contrib/mcp_server/references/sdk/`:
- `index.md`
- `sdk-classes.md`
- `server-lifecycle.md`
- `session-persistence.md`
- `tool-dispatch.md`
- `prompt-registration.md`
- `client-sampling.md`

### Approach

For each file, do a three-way read:
1. What does the prose currently claim?
2. What does the rewritten module code in `src/` and `modules/*/src/` actually do?
3. What does the installed 0.4 SDK in `vendor/mcp/sdk/` actually provide?

Where (1) disagrees with (2) or (3), rewrite (1).

### Cross-check before declaring done

For every `Mcp\` class/namespace/method mentioned in `references/sdk/`, confirm the symbol exists in `vendor/mcp/sdk/` by Grep or direct file read. An empty Grep for a symbol named in prose means the prose is stale.

### What to avoid

- No changes to the SDK itself, obviously.
- No refactors of call sites from within this task — if the docs reveal a call site that is wrong, file a note and stop; do not silently fix it here.
- No creation of new reference files unless the upgrade genuinely introduces a new integration surface that has no existing home.

</details>
