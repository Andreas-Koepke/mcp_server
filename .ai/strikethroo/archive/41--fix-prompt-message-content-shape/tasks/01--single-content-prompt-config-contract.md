---
id: 1
group: "prompt-config-contract"
dependencies: []
status: "completed"
created: 2026-06-25
skills:
  - drupal-config
  - php
---
# Single-content prompt config contract

## Objective
Change the configured prompt message contract so every
`McpPromptConfig` message stores one `role` and one typed `content` block.

## Skills Required
Drupal config entity and PHP implementation skills are required to update the
entity schema, validation, PHPDoc, and repository fixtures without adding
backwards compatibility for the old list-shaped prompt content.

## Acceptance Criteria
- [ ] `McpPromptConfig` documentation and validation treat message `content` as
  one typed content block, not a list of content blocks.
- [ ] Config schema for `mcp_server.mcp_prompt_config.*` describes each message
  `content` entry as a single typed block with `type` directly under `content`.
- [ ] Test module prompt config YAML stores `content.type` directly under
  `content` and does not use a sequence under `content`.
- [ ] List-shaped prompt message content is rejected by module-owned validation.
- [ ] Run
  `cd /var/www/html && vendor/bin/phpunit --filter McpPromptConfig web/modules/contrib/mcp_server/`
  or a narrower existing prompt config test filter; the command exits 0 or any
  unavailable matching test is documented before phase verification.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
Update only the configured prompt model in `mcp_server`. Do not modify tool
result content handling, do not add config migrations, and do not accept both
old and new shapes. Preserve support for typed `text`, `image`, `audio`, and
`resource` content blocks.

## Input Dependencies
No prior task output is required.

## Output Artifacts
- Updated `src/Entity/McpPromptConfig.php`.
- Updated `config/schema/mcp_server.schema.yml`.
- Updated prompt config fixtures under
  `tests/modules/mcp_server_test/config/install/`.
- Focused validation coverage where module-owned validation already lives.

## Implementation Notes
<details>
<summary>Execution guidance</summary>

Inspect `src/Entity/McpPromptConfig.php`, `config/schema/mcp_server.schema.yml`,
and the prompt config fixtures before editing. Find the existing validation
method for prompt messages and change only the cardinality rule for
`content`.

The new valid message shape is:

```yaml
messages:
  -
    role: user
    content:
      type: text
      text: 'Example'
```

The old invalid shape is:

```yaml
messages:
  -
    role: user
    content:
      -
        type: text
        text: 'Example'
```

Because this module is unreleased, do not add a transitional normalizer,
migration, or fallback that silently unwraps the old list. If the existing
tests do not directly instantiate or validate `McpPromptConfig`, add the
smallest meaningful coverage near the existing config/entity tests instead of
testing Drupal's config system itself.

</details>
