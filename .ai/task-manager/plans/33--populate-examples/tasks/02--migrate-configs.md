---
id: 2
group: "examples-config"
dependencies: []
status: "completed"
created: "2026-04-18"
skills:
  - drupal-backend
---
# Migrate prompt configs and create resource template config

## Objective
Copy 8 prompt configs from `mcp_server_test/config/install/` to `mcp_server_examples/config/install/` and create the resource template config, so that `drush en mcp_server_examples` immediately provides prompts and a working resource template.

## Skills Required
- drupal-backend: Drupal config entity install patterns, YAML config files

## Acceptance Criteria
- [ ] 7 prompt configs copied unchanged to `modules/mcp_server_examples/config/install/`
- [ ] `multi_provider_prompt.yml` copied with `test_static` changed to `static_list` and `test_query` changed to `entity_query`
- [ ] `mcp_server.resource_plugins.yml` created in `modules/mcp_server_examples/config/install/`
- [ ] All YAML files are valid and parseable

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- YAML config files matching Drupal config entity schema
- Config prefix `mcp_server.` (valid for submodule-installed parent config)

## Input Dependencies
None - this is a Phase 1 task.

## Output Artifacts
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.tennis_tip_basic.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.match_strategy.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.serve_technique.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.audio_coaching.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.comprehensive_lesson.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.tennis_resources.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.test_with_args.yml`
- `modules/mcp_server_examples/config/install/mcp_server.mcp_prompt_config.multi_provider_prompt.yml` (modified)
- `modules/mcp_server_examples/config/install/mcp_server.resource_plugins.yml`

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Step 1: Create config/install directory

```bash
mkdir -p modules/mcp_server_examples/config/install
```

### Step 2: Copy 7 prompt configs unchanged

Copy these files from `tests/modules/mcp_server_test/config/install/` to `modules/mcp_server_examples/config/install/`:
- `mcp_server.mcp_prompt_config.tennis_tip_basic.yml`
- `mcp_server.mcp_prompt_config.match_strategy.yml`
- `mcp_server.mcp_prompt_config.serve_technique.yml`
- `mcp_server.mcp_prompt_config.audio_coaching.yml`
- `mcp_server.mcp_prompt_config.comprehensive_lesson.yml`
- `mcp_server.mcp_prompt_config.tennis_resources.yml`
- `mcp_server.mcp_prompt_config.test_with_args.yml`

Use `cp` for each file. These are exact copies with no modifications needed.

### Step 3: Copy and modify multi_provider_prompt

Copy `mcp_server.mcp_prompt_config.multi_provider_prompt.yml` and make these changes:
- Change `plugin_id: test_static` to `plugin_id: static_list`
- Change `plugin_id: test_query` to `plugin_id: entity_query`

The `test_static` and `test_query` providers are test-only copies in `mcp_server_test`. The real production providers in `mcp_server_examples` are `static_list` and `entity_query`.

### Step 4: Create resource template config

Create `modules/mcp_server_examples/config/install/mcp_server.resource_plugins.yml`:
```yaml
plugins:
  - id: content_entity
    enabled: true
    configuration:
      enabled: true
      require_canonical_url: true
      denied_entity_types: []
```

This enables the `ContentEntityResourceTemplate` plugin from `mcp_server_examples` on module install. The `mcp_server.` prefix is standard Drupal practice for submodules installing parent module config.

</details>
