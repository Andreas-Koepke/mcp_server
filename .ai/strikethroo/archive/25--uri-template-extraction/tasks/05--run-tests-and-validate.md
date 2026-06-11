---
id: 5
group: "validation"
dependencies: [3, 4]
status: "completed"
created: 2025-12-01
skills:
  - phpunit
  - drupal-testing
---
# Run Tests and Validate Refactoring

## Objective
Execute all existing tests to verify the refactoring maintains backward compatibility and all functionality works correctly.

## Skills Required
- PHPUnit testing
- Drupal testing framework

## Acceptance Criteria
- [ ] All unit tests pass
- [ ] All kernel tests pass
- [ ] All functional tests pass (if any)
- [ ] PHPStan static analysis passes
- [ ] PHPCS linting passes

## Technical Requirements
- Run: `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/`
- Run: `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
- Run: `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`

## Input Dependencies
- Task 3: DrupalResourceProvider refactoring complete
- Task 4: ResourceTemplateBase refactoring complete

## Output Artifacts
- Test results confirming all tests pass
- Static analysis results confirming no new issues

## Implementation Notes
If any tests fail, analyze the failure to determine if:
1. The test is testing the old behavior (update test)
2. The refactoring introduced a bug (fix the code)
3. Variable naming changed (update consumers or test assertions)

Key areas to verify:
- `supportsResource()` returns correct boolean for various URIs
- `parseUri()` returns correct variable names and values
- Resource content retrieval works end-to-end
