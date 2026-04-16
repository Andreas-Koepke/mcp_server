---
id: 1
group: "submodule-scaffold"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create `mcp_server_examples` Submodule Skeleton

## Objective
Stand up `modules/mcp_server_examples/` as a valid, installable Drupal submodule with proper metadata, dependency declarations, and directory scaffolding — ready to receive the three relocated plugins.

Also remove `drupal:jsonapi` from core's `mcp_server.info.yml` (phase 1 prerequisite) since the dependency will follow the consumer into the new submodule.

## Skills Required
- drupal-backend: Drupal module scaffolding, `.info.yml` conventions, submodule directory layout.

## Acceptance Criteria
- [ ] `modules/mcp_server_examples/mcp_server_examples.info.yml` exists with correct metadata, `core_version_requirement: ^10 || ^11`, and `dependencies: [mcp_server:mcp_server, drupal:jsonapi]`.
- [ ] `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml` exists (empty placeholder).
- [ ] `modules/mcp_server_examples/src/Plugin/ResourceTemplate/` directory exists.
- [ ] `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/` directory exists.
- [ ] `modules/mcp_server_examples/tests/src/Functional/` directory exists.
- [ ] `modules/mcp_server_examples/tests/src/Kernel/` directory exists.
- [ ] `drupal:jsonapi` is removed from `mcp_server.info.yml` dependencies.
- [ ] `drush en mcp_server_examples` installs the submodule without errors on a running site.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/` passes.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Follow Drupal 11 submodule conventions (module inside `modules/` subdirectory of parent).
- The `.info.yml` must declare `type: module`, `package: Custom`, and both dependencies.
- No `composer.json` is needed inside the submodule (jsonapi ships with Drupal core).

## Input Dependencies
None — this is the first task.

## Output Artifacts
- `modules/mcp_server_examples/mcp_server_examples.info.yml`
- `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml` (empty)
- Directory scaffolding under `modules/mcp_server_examples/src/Plugin/` and `modules/mcp_server_examples/tests/src/`
- Updated `mcp_server.info.yml` (jsonapi dependency removed)

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

1. **Create the submodule directory**: `modules/mcp_server_examples/`

2. **Create `mcp_server_examples.info.yml`**:
   ```yaml
   name: 'MCP Server Examples'
   type: module
   description: 'Provides example resource template and completion provider plugins for MCP Server.'
   package: Custom
   core_version_requirement: ^10 || ^11
   dependencies:
     - mcp_server:mcp_server
     - drupal:jsonapi
   ```

3. **Create empty schema file**: `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml` — leave empty for now; task 3 will populate it.

4. **Create directory scaffolding**:
   - `modules/mcp_server_examples/src/Plugin/ResourceTemplate/`
   - `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/`
   - `modules/mcp_server_examples/tests/src/Functional/`
   - `modules/mcp_server_examples/tests/src/Kernel/`
   Place a `.gitkeep` in each empty directory if needed.

5. **Remove `drupal:jsonapi` from core `mcp_server.info.yml`**: Edit `/var/www/html/web/modules/contrib/mcp_server/mcp_server.info.yml` and remove the `- drupal:jsonapi` line from the `dependencies` array. This dependency now belongs exclusively to the examples submodule.

6. **Verify**: Run `drush cr` then `drush en mcp_server_examples -y` to confirm installability.

</details>
