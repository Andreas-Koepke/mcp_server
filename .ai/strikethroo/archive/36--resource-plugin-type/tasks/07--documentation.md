---
id: 7
group: "docs"
dependencies: [1, 3]
status: "completed"
created: "2026-04-19"
skills:
  - technical-writing
---

# Documentation: References and AGENTS.md

## Objective

Keep assistant-facing documentation authoritative after the new `ResourceProvider` plugin type lands: add a dedicated reference page, update the resources index, and extend the AGENTS.md navigation paragraph to name both plugin types and both config objects.

## Skills Required

- `technical-writing` — Reference documentation in the house style used by `references/`.

## Acceptance Criteria

- [ ] `references/resources/resource-providers.md` exists and mirrors the structure and depth of `references/resources/resource-plugins.md` — interface shape, registration path (mentioning `Builder::addResource`), config object name `mcp_server.resource_providers`, admin form location (`modules/mcp_server_ui/src/Form/ResourceProviderSettingsForm.php`), and a note that the first built-in example (`content_type_list`) ships in `mcp_server_examples`.
- [ ] `references/resources/index.md` adds a new bullet pointing to `resource-providers.md` with a one-line description.
- [ ] `AGENTS.md` — the "When working with resources" paragraph now names **both** plugin types (`ResourceTemplateInterface` and `ResourceProviderInterface`) and **both** config objects (`mcp_server.resource_plugins`, `mcp_server.resource_providers`). No new top-level section — only extend the existing paragraph.
- [ ] No change to top-level `README.md` or to `mcp_server.info.yml` (per plan).

## Technical Requirements

- Match the markdown style of existing files in `references/resources/`: ATX headers, fenced code blocks with language, cross-links relative to the repo root.
- Keep terminology consistent: "Resource Provider" (capitalized) for the plugin type; "concrete resource" for the MCP protocol concept.
- Mention that subscriptions / `notifications/resources/list_changed` are out of scope and point at `.ai/task-manager/scratch/resource-provider-notifications-followup.md`.

## Input Dependencies

- Task 01 (contract) — names the interface, base, manager.
- Task 03 (factory wiring) — names the registration path that the doc describes.

## Output Artifacts

- `references/resources/resource-providers.md` (new)
- Updated `references/resources/index.md`
- Updated `AGENTS.md`

## Implementation Notes

<details>

**Before writing `resource-providers.md`, read `references/resources/resource-plugins.md`** and copy its section ordering: short intro, interface overview, registration path, config schema, admin UI pointer, example plugins list, caveats. Adjust for the provider-specific details (e.g. `Builder::addResource()` vs `addResourceTemplate()`, `mcp_server.resource_providers` vs `mcp_server.resource_plugins`, `ResourceProviderSettingsForm` vs `ResourcePluginSettingsForm`).

**`references/resources/index.md`** — add a bullet like:

```markdown
- [Resource Providers](resource-providers.md) — `#[ResourceProvider]` plugins that enumerate concrete MCP resources (fully-qualified URIs) surfaced via `resources/list`.
```

**`AGENTS.md`** — locate the paragraph starting `**When** working with resources —` and extend it, keeping the existing "Note that `ContentEntityResourceTemplate` lives in `modules/mcp_server_examples/`" callout intact and adding the parallel callout for `ContentTypeListResource`. Final wording should make clear that both plugin types exist side by side, reference both config object names, and link to both reference docs.

**Verification:**
```bash
cd /var/www/html && find web/modules/contrib/mcp_server/references/resources -type f
# Expect: index.md, resource-plugins.md, resource-providers.md
```

</details>
