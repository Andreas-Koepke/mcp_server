---
id: 6
group: "verification"
dependencies: [2, 3, 4]
status: "completed"
created: 2026-04-19
skills:
  - php
  - unit-testing
---
# Run automated verification (`phpunit` + `phpcs` + `phpstan`) and close regressions

## Objective

Execute the module's standard automated verification suite against the rewritten code and drive it to green without introducing new suppressions. Any failures are regressions from the SDK rewrite and must be fixed at the source (code or migration map), not masked.

## Skills Required

- `php` — most fixes here are small call-site corrections the larger rewrite missed.
- `unit-testing` — the PHPUnit suite's failures diagnose wire-level DTO issues and plugin-discovery issues that the rewrite may have missed.

## Acceptance Criteria

- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/` passes with no new skips or suppressions attributable to this upgrade.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/` exits clean.
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` exits clean with no new `@phpstan-ignore` annotations compared to the pre-upgrade state.
- [ ] `vendor/bin/drush cache:rebuild` exits clean after the rewrites; plugin discovery logs no errors.
- [ ] A removed-symbol sweep has been run: for every symbol the migration map flagged as removed or renamed, `rg 'Mcp\\OldSymbol' web/modules/contrib/mcp_server/` returns no matches.

## Technical Requirements

- All commands run from `/var/www/html`.
- Fixes discovered during this task go into the appropriate file (core, tool bridge, examples). They are *not* centralized into a new compatibility shim.
- Do not update `references/sdk/` docs from within this task. If a fix here reveals docs drift introduced by task 5, reopen task 5 rather than duplicating the work.

## Input Dependencies

- Task 2: rewritten core call sites.
- Task 3: rewritten tool-bridge call sites.
- Task 4: rewritten example call sites.

## Output Artifacts

- Any additional small fixes to files under `src/`, `modules/mcp_server_tool_bridge/`, or `modules/mcp_server_examples/` needed to reach green.

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### Commands

From `/var/www/html`:

```
vendor/bin/phpunit \
  web/modules/contrib/mcp_server/tests/ \
  web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ \
  web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/

vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/

vendor/bin/phpstan analyse web/modules/contrib/mcp_server/

vendor/bin/drush cache:rebuild
```

### Removed-symbol sweep

The migration map from task 1 lists every SDK symbol whose status is "removed" or "renamed". For each of those 0.1 symbols, run:

```
rg -n 'Mcp\\<OldPath>' web/modules/contrib/mcp_server/
```

Every such grep must return no matches for the task to pass. Archive folders (`.ai/task-manager/archive/**`) may legitimately mention old names in historical plan documents — those are not call sites and do not block this task.

### What to avoid

- Do not add `@phpstan-ignore`, `@phpcs:ignore`, `@phpstan-ignore-next-line`, or any suppression comment as part of this task.
- Do not delete or skip tests to make the suite green. If a test is genuinely obsolete under 0.4 (for instance, it asserted a DTO shape that 0.4 no longer produces), rewrite it to assert the new shape. Do not `markTestSkipped` as a workaround.
- Do not edit `AGENTS.md`, `CLAUDE.md`, or `references/sdk/` files from this task; documentation is task 5's scope.

</details>
