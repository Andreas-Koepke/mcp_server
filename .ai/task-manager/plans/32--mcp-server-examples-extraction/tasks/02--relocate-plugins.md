---
id: 2
group: "plugin-relocation"
dependencies: [1]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Relocate the Three Plugin Implementations to `mcp_server_examples`

## Objective
Move `ContentEntityResourceTemplate`, `EntityQueryCompletionProvider`, and `StaticListCompletionProvider` from core's `src/Plugin/` tree into `modules/mcp_server_examples/src/Plugin/`, re-namespace them to `Drupal\mcp_server_examples\Plugin\...`, and remove the now-empty core plugin directories.

## Skills Required
- drupal-backend: Drupal plugin system, attribute-based discovery, namespace conventions.
- php: Namespace refactoring, PSR-4 autoloading.

## Acceptance Criteria
- [ ] `modules/mcp_server_examples/src/Plugin/ResourceTemplate/ContentEntityResourceTemplate.php` exists with namespace `Drupal\mcp_server_examples\Plugin\ResourceTemplate`.
- [ ] `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/EntityQueryCompletionProvider.php` exists with namespace `Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider`.
- [ ] `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/StaticListCompletionProvider.php` exists with namespace `Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider`.
- [ ] All three files retain their original plugin IDs (`content_entity`, `entity_query`, `static_list`).
- [ ] Attribute references (`Drupal\mcp_server\Attribute\ResourceTemplate`, `Drupal\mcp_server\Attribute\PromptArgumentCompletionProvider`) and base class / interface imports still point at core.
- [ ] `src/Plugin/ResourceTemplate/` directory in core is deleted (no concrete implementations remain).
- [ ] `src/Plugin/PromptArgumentCompletionProvider/` directory in core is deleted.
- [ ] `grep -r "ContentEntityResourceTemplate" web/modules/contrib/mcp_server/src/` returns zero matches.
- [ ] `grep -r "EntityQueryCompletionProvider" web/modules/contrib/mcp_server/src/` returns zero matches.
- [ ] `grep -r "StaticListCompletionProvider" web/modules/contrib/mcp_server/src/` returns zero matches.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/src/` passes.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Plugin IDs must remain stable so existing `McpPromptConfig` and resource config entities continue working.
- Attribute class references and base class / interface `use` statements must still import from `Drupal\mcp_server\...` (they live in core).
- `ContainerFactoryPluginInterface` implementation on `ContentEntityResourceTemplate` must be preserved.

## Input Dependencies
- Task 1: Submodule skeleton with target directories.

## Output Artifacts
- Three plugin files under `modules/mcp_server_examples/src/Plugin/`.
- Empty (deleted) `src/Plugin/ResourceTemplate/` and `src/Plugin/PromptArgumentCompletionProvider/` directories in core.

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

For each of the three files:

1. **ContentEntityResourceTemplate.php**:
   - Source: `src/Plugin/ResourceTemplate/ContentEntityResourceTemplate.php`
   - Destination: `modules/mcp_server_examples/src/Plugin/ResourceTemplate/ContentEntityResourceTemplate.php`
   - Change namespace from `Drupal\mcp_server\Plugin\ResourceTemplate` to `Drupal\mcp_server_examples\Plugin\ResourceTemplate`
   - Keep all `use` statements referencing `Drupal\mcp_server\Attribute\ResourceTemplate`, `Drupal\mcp_server\Plugin\ResourceTemplateBase`, `Drupal\mcp_server\Plugin\ResourceTemplateInterface` as-is — these remain in core.
   - Keep plugin ID `content_entity` in the `#[ResourceTemplate(...)]` attribute unchanged.

2. **EntityQueryCompletionProvider.php**:
   - Source: `src/Plugin/PromptArgumentCompletionProvider/EntityQueryCompletionProvider.php`
   - Destination: `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/EntityQueryCompletionProvider.php`
   - Change namespace from `Drupal\mcp_server\Plugin\PromptArgumentCompletionProvider` to `Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider`
   - Keep the `#[PromptArgumentCompletionProvider(...)]` attribute reference pointing at `Drupal\mcp_server\Attribute\PromptArgumentCompletionProvider`.
   - Keep plugin ID `entity_query` unchanged.

3. **StaticListCompletionProvider.php**:
   - Same pattern as above.
   - Change namespace to `Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider`.
   - Keep plugin ID `static_list` unchanged.

4. **Delete empty core directories**:
   - Remove `src/Plugin/ResourceTemplate/` (should now be empty).
   - Remove `src/Plugin/PromptArgumentCompletionProvider/` (should now be empty).
   - The plugin managers in core still work — they use attribute-based discovery which returns `[]` when no plugins exist in the namespace.

5. **Verify plugin discovery**: After `drush cr`, with `mcp_server_examples` enabled, run:
   ```
   drush php:eval "print_r(array_keys(\Drupal::service('plugin.manager.mcp_server.resource_template')->getDefinitions()));"
   ```
   Should show `content_entity`. Disable the submodule and confirm it returns empty.

</details>
