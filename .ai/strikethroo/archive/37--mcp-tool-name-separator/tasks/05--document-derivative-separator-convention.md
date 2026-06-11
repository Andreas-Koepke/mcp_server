---
id: 5
group: "documentation"
dependencies: [3]
status: "completed"
created: 2026-04-26
skills:
  - technical-writing
---
# Document the dot-separator convention in references/

## Objective

Add a short reference note describing the dot separator, the discovery decorator, the trait, and the constant requirement on plugin base classes — discoverable to any contributor adding a new `mcp_server` plugin manager or deriver.

## Skills Required

- `technical-writing` — concise reference documentation in the project's existing style.

## Acceptance Criteria

- [ ] A new section titled "Derivative plugin ID separator" (or equivalent) is added to `references/tools/index.md`, OR a new top-level file `references/conventions.md` exists with the same content. Implementer's call — pick the placement that best fits the existing reference layout.
- [ ] Section names: `DotDerivativeDiscoveryDecorator`, `DotDerivativeSeparatorTrait`, and the `const DERIVATIVE_SEPARATOR = '.'` requirement on plugin base classes.
- [ ] Section explains *why*: MCP `NameValidator` rejects `:`; the decorator changes encoding; the constant keeps `getBaseId()`/`getDerivativeId()` introspection consistent.
- [ ] If the new section lives in a new file, it is cross-linked from `references/tools/index.md` (one short pointer line is sufficient).
- [ ] Documentation reads naturally to a contributor seeing the codebase for the first time — no jargon-heavy paragraphs.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Markdown formatting consistent with existing files under `references/`.
- 80-char comment guideline does not apply to prose; long paragraphs are fine but prefer terse, scannable structure.
- No code blocks longer than ~10 lines — link to the source files instead of duplicating their bodies.

## Input Dependencies

- Task 3: The decorator/trait/constant pattern must be in place (and the modified files must exist) so the documentation accurately describes the codebase.

## Output Artifacts

- New section in `references/tools/index.md` OR new file `references/conventions.md` (with cross-link from `references/tools/index.md`).

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Suggested content outline

```
### Derivative plugin ID separator

Drupal's plugin discovery encodes derivative plugin IDs as
`base_plugin_id:derivative_id`. The MCP `NameValidator` rejects `:` in tool,
prompt, and resource names. `mcp_server` exposes plugin IDs directly as MCP
wire names, so the colon is fatal for any deriver attached to an `mcp_server`
plugin manager.

This module replaces the discovery-layer encoding with `.`:

- `Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator` — subclass
  of `ContainerDerivativeDiscoveryDecorator` that overrides `encodePluginId()`
  and `decodePluginId()` to use `.`.
- `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` — overrides
  `DefaultPluginManager::getDiscovery()` to wire up the dot decorator. Every
  `mcp_server` plugin manager `use`s this trait.
- `const DERIVATIVE_SEPARATOR = '.'` on every plugin base class — keeps
  `PluginBase::getBaseId()` / `getDerivativeId()` introspection in sync with
  the encoded ID.

A new plugin manager added to this module must `use DotDerivativeSeparatorTrait`,
and any new plugin base class under `src/Plugin/` must declare
`public const DERIVATIVE_SEPARATOR = '.';`. A unit test under
`tests/src/Unit/Plugin/PluginBaseDerivativeSeparatorTest.php` enforces the
constant on every `*Base.php` class.
```

Exact wording is the implementer's choice — match the prevailing tone in `references/tools/index.md`.

### Read first

Inspect `references/tools/index.md` to decide whether the section fits there or warrants a new `references/conventions.md`. If the file is already long and tools-specific, prefer the new file with a one-line pointer in `references/tools/index.md`. If it has a "general conventions" or "see also" area at the top, embed there.

### No AGENTS.md edit

Per plan 37 documentation requirements, AGENTS.md is unchanged.

</details>
