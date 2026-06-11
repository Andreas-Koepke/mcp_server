---
id: 6
group: "validation"
dependencies: [4, 5]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Run lint, static analysis, and full test suite validation

## Objective
Run PHPCS, PHPStan, and the full PHPUnit test suites for both `mcp_server` and `mcp_server_ui` to confirm the entire split is clean. Fix any issues found. Perform the static audit grep checks from the plan's success criteria.

## Skills Required
- drupal-backend: PHPCS Drupal/DrupalPractice standards, PHPStan, PHPUnit execution.

## Acceptance Criteria
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/` passes
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` passes
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/` passes
- [ ] `grep -r "Drupal\\\\mcp_server\\\\Form\\\\McpPromptConfigForm" web/modules/contrib/mcp_server/src/` returns zero matches
- [ ] `grep -r "Drupal\\\\mcp_server\\\\McpPromptConfigListBuilder" web/modules/contrib/mcp_server/src/` returns zero matches
- [ ] No old namespace references remain outside `.ai/` directories

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- All four validation commands from AGENTS.md must pass
- Any PHPCS or PHPStan errors introduced by the split must be fixed in-place
- The grep audit confirms no stale namespace references leaked into core src

## Input Dependencies
- Task 4: core tests updated
- Task 5: UI tests created

## Output Artifacts
- Clean validation output (all checks green)
- Any fixups applied to source files

## Implementation Notes
<details>

1. Run each command in sequence. Fix errors as they appear:
   ```bash
   cd /var/www/html
   vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/
   vendor/bin/phpstan analyse web/modules/contrib/mcp_server/
   vendor/bin/phpunit web/modules/contrib/mcp_server/tests/
   vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/
   ```

2. Run the namespace audit greps:
   ```bash
   grep -r "Drupal\\\\mcp_server\\\\Form\\\\McpPromptConfigForm" web/modules/contrib/mcp_server/src/
   grep -r "Drupal\\\\mcp_server\\\\McpPromptConfigListBuilder" web/modules/contrib/mcp_server/src/
   grep -r "Drupal\\\\mcp_server\\\\Form\\\\ResourcePluginSettingsForm" web/modules/contrib/mcp_server/src/
   grep -r "Drupal\\\\mcp_server\\\\Form\\\\PluginSelectionFormTrait" web/modules/contrib/mcp_server/src/
   ```
   All should return zero matches.

3. If PHPCS reports issues in moved files (e.g., line length, missing docblocks), fix them in the `modules/mcp_server_ui/` copies.

4. If PHPStan reports type errors due to the namespace changes, fix the `use` statements or type hints.

5. If tests fail, debug and fix the root cause — do NOT add workarounds or test-specific conditionals.

</details>
