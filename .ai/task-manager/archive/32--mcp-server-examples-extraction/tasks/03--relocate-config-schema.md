---
id: 3
group: "plugin-relocation"
dependencies: [2]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Relocate Plugin-Specific Configuration Schema to `mcp_server_examples`

## Objective
Move the three plugin-scoped schema entries from core's `mcp_server.schema.yml` into `mcp_server_examples.schema.yml`, so config schema follows the code that defines the keys.

## Skills Required
- drupal-backend: Drupal config schema system, YAML schema conventions.

## Acceptance Criteria
- [ ] `mcp_server.completion_provider.static_list` schema entry is removed from `config/schema/mcp_server.schema.yml` and added to `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`.
- [ ] `mcp_server.completion_provider.entity_query` schema entry is removed from `config/schema/mcp_server.schema.yml` and added to `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`.
- [ ] `mcp_server.resource_template.content_entity` schema entry is removed from `config/schema/mcp_server.schema.yml` and added to `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`.
- [ ] Generic plugin-type schemas (`mcp_server.resource_template.*`, `mcp_server.resource_plugins`, base completion provider schema) remain in core.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/config/schema/` passes.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Schema key names stay identical (e.g., `mcp_server.completion_provider.entity_query`) — they are keyed by plugin ID and must match regardless of which module declares them.
- The `mcp_server.resource_template.*` wildcard schema remains in core — it's the base/fallback for all resource template plugins.

## Input Dependencies
- Task 2: Plugins relocated (schema must follow code).

## Output Artifacts
- Updated `config/schema/mcp_server.schema.yml` (three entries removed).
- Populated `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`.

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

1. **Open `config/schema/mcp_server.schema.yml`** and identify the three plugin-specific entries to extract:

   **Lines ~241-251** — `mcp_server.completion_provider.static_list`:
   ```yaml
   mcp_server.completion_provider.static_list:
     type: mapping
     label: 'Static List Completion Provider Configuration'
     mapping:
       values:
         type: sequence
         label: 'Static Values'
         nullable: true
         sequence:
           type: string
           label: 'Value'
   ```

   **Lines ~253-264** — `mcp_server.completion_provider.entity_query`:
   ```yaml
   mcp_server.completion_provider.entity_query:
     type: mapping
     label: 'Entity Query Completion Provider Configuration'
     mapping:
       entity_type:
         type: string
         label: 'Entity Type'
         nullable: true
       bundle:
         type: string
         label: 'Bundle'
         nullable: true
   ```

   **Lines ~297-315** — `mcp_server.resource_template.content_entity`:
   ```yaml
   mcp_server.resource_template.content_entity:
     type: mapping
     label: 'Content Entity Resource Template Configuration'
     mapping:
       enabled:
         type: boolean
         label: 'Enabled'
       require_canonical_url:
         type: boolean
         label: 'Require Canonical URL'
         description: 'Whether to require entities to have canonical link templates'
       denied_entity_types:
         type: sequence
         label: 'Denied Entity Types'
         description: 'Entity types to exclude from MCP resource exposure'
         sequence:
           type: string
           label: 'Entity Type ID'
   ```

2. **Remove** these three entries from `mcp_server.schema.yml`.

3. **Write** them into `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`. The key names remain identical since Drupal's config schema system resolves them globally by key name, not by module.

4. **Keep in core**: `mcp_server.resource_template.*` (wildcard base), `mcp_server.resource_plugins` (config object), and any generic completion provider schema.

5. **Verify**: Run `drush cr` and confirm no config schema warnings appear when `mcp_server_examples` is enabled.

</details>
