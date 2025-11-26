---
id: 3
group: "validation"
dependencies: [2]
status: "completed"
created: 2025-11-27
skills:
  - php
  - testing
---
# Run Tests and Verify Cleanup

## Objective

Verify that the codebase is clean after removing obsolete infrastructure by running all tests and static analysis.

## Skills Required

- PHPUnit testing
- PHPStan static analysis
- Drupal testing patterns

## Acceptance Criteria

- [ ] All remaining PHPUnit tests pass
- [ ] PHPStan analysis passes without errors related to removed code
- [ ] No orphaned references to deleted classes/services
- [ ] Cache rebuilds successfully
- [ ] No PHP errors in Drupal log

## Technical Requirements

Commands to run:
```bash
cd /var/www/html
vendor/bin/drush cache:rebuild
vendor/bin/phpunit web/modules/contrib/mcp_server/tests/
vendor/bin/phpstan analyse web/modules/contrib/mcp_server/
```

If any tests fail due to missing classes:
- Update the failing test to remove references to deleted code
- Or delete the test if it only tests removed functionality

## Input Dependencies

Task 2: Controller updated

## Output Artifacts

- Clean test run output
- PHPStan passing
- Verification that remaining code works

## Implementation Notes

- Focus on ensuring no broken references remain
- Tests for removed features should have been deleted in Task 1
- Any remaining failures indicate missed cleanup
