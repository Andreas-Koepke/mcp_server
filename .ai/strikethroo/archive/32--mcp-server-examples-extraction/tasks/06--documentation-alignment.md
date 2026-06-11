---
id: 6
group: "documentation"
dependencies: [2]
status: "completed"
created: "2026-04-15"
skills:
  - technical-writing
---
# Update Documentation to Reflect Plugin Relocation

## Objective
Update all reference documentation, READMEs, and project metadata files to reflect that the three example plugins now live in `mcp_server_examples`, so contributors and agent tools find code in the correct location.

## Skills Required
- technical-writing: Clear documentation, consistent cross-references, Markdown formatting.

## Acceptance Criteria
- [ ] `modules/mcp_server_examples/README.md` exists with a quick-start guide describing each example plugin and how to enable the submodule (`drush en mcp_server_examples`).
- [ ] `references/prompts/completion-providers.md` clearly indicates that `EntityQueryCompletionProvider` and `StaticListCompletionProvider` are shipped by `mcp_server_examples`, not core.
- [ ] `references/resources/index.md` (or the relevant resource reference file) marks `ContentEntityResourceTemplate` as shipped by `mcp_server_examples`; the `ResourceTemplateInterface` / `ResourceTemplateBase` walkthroughs remain attributed to core.
- [ ] Root `README.md` lists all five modules (core + `mcp_server_ui`, `mcp_server_tool_bridge`, `mcp_server_oauth`, `mcp_server_examples`) with one-line descriptions in the "Modules" section.
- [ ] `AGENTS.md` includes a pointer noting that `ContentEntityResourceTemplate` and the two completion providers now live in `modules/mcp_server_examples/`.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Do not change code — documentation only.
- Keep existing documentation structure; add annotations/sections rather than rewriting entire files.
- Follow 80-char line limit in documentation where the project uses it.

## Input Dependencies
- Task 2: Plugins relocated (documentation must match code location).

## Output Artifacts
- `modules/mcp_server_examples/README.md` (new).
- Updated `references/prompts/completion-providers.md`.
- Updated `references/resources/index.md` (or equivalent resource reference).
- Updated root `README.md`.
- Updated `AGENTS.md`.

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### 1. `modules/mcp_server_examples/README.md` (new)

Create a concise README with:
- Module name and purpose (one paragraph).
- Installation: `drush en mcp_server_examples`.
- Description of each plugin:
  - **ContentEntityResourceTemplate** (`content_entity`): Exposes Drupal content entities as MCP resources using JSON:API serialization. URI pattern: `drupal://entity/{entity_type}/{entity_id}`.
  - **EntityQueryCompletionProvider** (`entity_query`): Provides autocomplete suggestions by querying Drupal entities. Configurable by entity type and bundle.
  - **StaticListCompletionProvider** (`static_list`): Provides autocomplete from a static list of configured values.
- Note that these plugins were extracted from core to keep the MCP protocol surface clean.

### 2. `references/prompts/completion-providers.md`

Find the sections describing `EntityQueryCompletionProvider` and `StaticListCompletionProvider`. Add a note like:

> **Note:** These providers are shipped by the `mcp_server_examples` submodule. Enable it with `drush en mcp_server_examples`.

Update any namespace references from `Drupal\mcp_server\Plugin\PromptArgumentCompletionProvider\...` to `Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider\...`.

### 3. `references/resources/index.md`

If `ContentEntityResourceTemplate` is described here, add a similar note marking it as shipped by `mcp_server_examples`. Update namespace references. Keep the `ResourceTemplateInterface` and `ResourceTemplateBase` walkthrough sections attributed to core.

If the content entity resource template walkthrough is in `references/resources/resource-plugins.md` instead, update that file.

### 4. Root `README.md`

Find or create a "Modules" or "Submodules" section. List:
- **mcp_server** (core): MCP protocol implementation, plugin managers, HTTP/STDIO transports.
- **mcp_server_ui**: Admin UI for managing MCP tools, prompts, and resources.
- **mcp_server_tool_bridge**: Bridges Drupal Tool API tools into MCP.
- **mcp_server_oauth**: OAuth2 authentication for MCP endpoints.
- **mcp_server_examples**: Example resource template and completion provider plugins.

### 5. `AGENTS.md`

In the architecture reference section, add a line like:

> **When** working with the example plugins (`ContentEntityResourceTemplate`, `EntityQueryCompletionProvider`, `StaticListCompletionProvider`), **note** that they now live in `modules/mcp_server_examples/`. Enable the submodule to make them available.

</details>
