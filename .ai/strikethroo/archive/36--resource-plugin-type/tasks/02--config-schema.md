---
id: 2
group: "core-contract"
dependencies: []
status: "completed"
created: "2026-04-19"
skills:
  - drupal-backend
---

# Config Object and Schema for Resource Providers

## Objective

Add the `mcp_server.resource_providers` config object and its schema entries so that enablement and per-plugin configuration for resource providers can be validated and stored alongside the existing `mcp_server.resource_plugins` config.

## Skills Required

- `drupal-backend` — Drupal config schema (`config_object`, mapping fallbacks, wildcard keys).

## Acceptance Criteria

- [ ] `config/schema/mcp_server.schema.yml` has a new `mcp_server.resource_providers` entry (type `config_object`) with a `plugins` sequence mirroring the existing `mcp_server.resource_plugins` definition.
- [ ] `config/schema/mcp_server.schema.yml` has a new wildcard fallback `mcp_server.resource_provider.*` (type `mapping`, key `enabled: boolean`).
- [ ] The schema file is valid YAML and passes Drupal config schema validation (no duplicate keys, proper indentation).
- [ ] `phpcs --standard=Drupal,DrupalPractice` passes on the schema file.

## Technical Requirements

- Sequence item shape must match the existing `mcp_server.resource_plugins` → `plugins` sequence: `id` (string), `enabled` (boolean), `configuration` referencing `mcp_server.resource_provider.[%parent.id]`.
- No `config/install` entry for core (core ships zero providers; the example in `mcp_server_examples` seeds its own).

## Input Dependencies

None. The schema file is independent from PHP changes.

## Output Artifacts

- Updated `config/schema/mcp_server.schema.yml` with two new top-level schema entries.

## Implementation Notes

<details>

Append to `config/schema/mcp_server.schema.yml` (keep the existing `mcp_server.resource_plugins` and `mcp_server.resource_template.*` blocks intact):

```yaml
mcp_server.resource_providers:
  type: config_object
  label: 'MCP Resource Provider Settings'
  mapping:
    plugins:
      type: sequence
      label: 'Plugin configurations'
      sequence:
        type: mapping
        label: 'Plugin configuration'
        mapping:
          id:
            type: string
            label: 'Plugin ID'
          enabled:
            type: boolean
            label: 'Enabled'
          configuration:
            type: mcp_server.resource_provider.[%parent.id]
            label: 'Plugin-specific configuration'

# Base schema for resource provider plugins
mcp_server.resource_provider.*:
  type: mapping
  label: 'Resource Provider Plugin Configuration'
  mapping:
    enabled:
      type: boolean
      label: 'Enabled'
```

**Verification after implementation:**
```bash
cd /var/www/html && vendor/bin/drush cache:rebuild
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/config/schema/mcp_server.schema.yml
```

</details>
