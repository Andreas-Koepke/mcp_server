---
id: 2
group: "context-logger-fix"
dependencies: [1]
status: "completed"
created: 2026-06-01
skills:
  - phpunit
  - drupal-backend
---
# Add Drupal-native placeholder regression test and validate the suite

## Objective
Add a regression unit test proving that Drupal-native `@key`/`%key`/`:key`
context keys already present in the message are skipped (no suffix, no
duplication), plus a false-positive guard test. Confirm the existing tests stay
green and that `phpcs`, `phpstan`, and the full module test suite pass.

## Skills Required
- `phpunit`: Author unit tests in the existing `McpContextLoggerTest`.
- `drupal-backend`: Validate against Drupal's coding standards and static
  analysis tooling.

## Acceptance Criteria
- [ ] New test in `tests/src/Unit/Logger/McpContextLoggerTest.php` feeds message
      `'MCP Server build failed: @message | @trace'` with context
      `['@message' => 'Boom', '@trace' => '#0 /x.php(1)']` and asserts the inner
      record's message is unchanged (no appended suffix) and that no
      `@mcp_@message`/`@mcp_@trace` keys were added to context.
- [ ] A false-positive guard assertion: a sigil-less key whose name is a
      substring of the message text still gets surfaced as a suffix (i.e. the
      sigil check did not over-skip).
- [ ] All existing `McpContextLoggerTest` cases remain green (SDK surfacing,
      exception expansion, PSR-3 skip, enum, complex/array, truncation,
      non-Throwable scalar).
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice
      web/modules/contrib/mcp_server/` is clean.
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` is clean.
- [ ] The full module test suite passes.

## Technical Requirements
- File: `tests/src/Unit/Logger/McpContextLoggerTest.php` (extends `UnitTestCase`,
  uses `ColinODell\PsrTestLogger\TestLogger`).
- Run from `/var/www/html`.

## Input Dependencies
- Task 1: the patched `McpContextLogger` matching logic and docblock.

## Output Artifacts
- New/extended regression test(s) in `McpContextLoggerTest`.

## Implementation Notes
<details>
<summary>Detailed guidance</summary>

Add a focused test method, e.g. `testDrupalNativePlaceholdersAreSkipped()`,
mirroring the style of the existing `testPsr3PlaceholdersAreSkipped()`:

```php
public function testDrupalNativePlaceholdersAreSkipped(): void {
  $inner = new TestLogger();
  $logger = new McpContextLogger($inner);

  $logger->log(LogLevel::ERROR, 'MCP Server build failed: @message | @trace', [
    '@message' => 'Boom',
    '@trace' => '#0 /x.php(1)',
  ]);

  $record = $inner->records[0];
  $this->assertSame('MCP Server build failed: @message | @trace', $record['message']);
  $this->assertArrayNotHasKey('@mcp_@message', $record['context']);
  $this->assertArrayNotHasKey('@mcp_@trace', $record['context']);
}
```

For the false-positive guard, assert a sigil-less key that is a substring of the
message is still surfaced (the Drupal-sigil branch must NOT apply to it). For
example, message `'Tool failed'` with context `['Tool' => 'x']` — `Tool` is a
substring of the message but is sigil-less, so it must still produce
`Tool="@mcp_Tool"`. You may add this as a second test method or as additional
assertions; keep test methods single-purpose and readable.

Do NOT add a Functional or FunctionalJavaScript test — these are pure unit
tests. Do NOT test framework behaviour (LogMessageParser, dblog rendering); the
plan's Self Validation harness is a manual check, not a committed test. Only the
decorator's own skip/surface logic is in scope.

Commands:
- Decorator tests: `cd /var/www/html && vendor/bin/phpunit --filter
  McpContextLoggerTest web/modules/contrib/mcp_server/tests/`
- Lint: `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice
  web/modules/contrib/mcp_server/`
- Static analysis: `cd /var/www/html && vendor/bin/phpstan analyse
  web/modules/contrib/mcp_server/`
- Full suite: see the commands in `AGENTS.md`.
</details>
