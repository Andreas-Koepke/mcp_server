---
id: 4
group: "tests"
dependencies: [3]
status: "completed"
created: 2026-04-26
skills:
  - drupal-backend
  - unit-testing
---
# Add tests asserting MCP-compatible derivative encoding

## Objective

Lock in the dot-separator contract with two targeted tests:

1. A unit test that reflects on every `*Base.php` class under `src/Plugin/` and asserts `DERIVATIVE_SEPARATOR === '.'`. Catches a forgotten override on any future base class.
2. A kernel test that exercises the `mcp_server_tool_bridge` deriver (the only deriver in the in-tree codebase) and asserts (a) the discovered derivative plugin ID contains `.` and not `:` and (b) the ID passes `Mcp\Capability\Validator\NameValidator::isValid()`.

## Skills Required

- `drupal-backend` — knowledge of Drupal kernel test base class, plugin manager service IDs, derivative discovery.
- `unit-testing` — PHPUnit unit testing with reflection.

## Acceptance Criteria

- [ ] Unit test file exists at `tests/src/Unit/Plugin/PluginBaseDerivativeSeparatorTest.php`. Iterates every `*Base.php` under `src/Plugin/` and asserts `DERIVATIVE_SEPARATOR` is `'.'`.
- [ ] Kernel test file exists at `modules/mcp_server_tool_bridge/tests/src/Kernel/DerivativeSeparatorTest.php`. Creates one `mcp_tool_config` entity, fetches the tool plugin manager definitions, and asserts:
  - At least one derivative key contains `.` (e.g., `tool_api.<entity_id>`).
  - No discovered key emitted by the bridge deriver contains `:`.
  - All discovered derivative keys pass `\Mcp\Capability\Validator\NameValidator::isValid()`.
- [ ] Both tests pass when run via the project's PHPUnit command.
- [ ] Tests follow AGENTS.md "test what your module does, not what the framework does" — no test of `DefaultPluginManager` internals.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Unit test extends `Drupal\Tests\UnitTestCase`.
- Kernel test extends `Drupal\KernelTests\KernelTestBase`.
- Kernel test enables modules: `mcp_server`, `mcp_server_tool_bridge`, plus any module dependencies of those (read each `.info.yml` and add what's required).
- The kernel test creates an `mcp_tool_config` entity programmatically. The simplest approach: load the `McpToolConfig` config-entity class, instantiate one with a unique ID, and `->save()` it. Inspect `modules/mcp_server_tool_bridge/src/Entity/McpToolConfig.php` to see required properties.
- Use `\Drupal::service('plugin.manager.mcp_server.tool')` to fetch the `ToolPluginManager` and call `->getDefinitions()`.
- Import `Mcp\Capability\Validator\NameValidator` from the `mcp/sdk` package.

## Input Dependencies

- Task 3: Plugin managers and base classes must be modified for the assertions to pass.

## Output Artifacts

- `tests/src/Unit/Plugin/PluginBaseDerivativeSeparatorTest.php`
- `modules/mcp_server_tool_bridge/tests/src/Kernel/DerivativeSeparatorTest.php`

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Meaningful Test Strategy Guidelines

Your critical mantra for test generation is: "write a few tests, mostly integration".

- Test what THIS module changes (the dot separator contract), not Drupal's discovery internals.
- Combine related assertions in one test method to amortize expensive setup.
- Avoid one-test-per-base-class pattern — iterate via reflection in a single test method.

### Unit Test: PluginBaseDerivativeSeparatorTest

Located at `tests/src/Unit/Plugin/PluginBaseDerivativeSeparatorTest.php`.

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Plugin;

use Drupal\Tests\UnitTestCase;

/**
 * Asserts every mcp_server plugin base class declares DERIVATIVE_SEPARATOR='.'.
 *
 * If a future base class is added under src/Plugin/ without overriding the
 * constant, getBaseId()/getDerivativeId() introspection will diverge from the
 * encoding used by DotDerivativeDiscoveryDecorator. This test catches that
 * regression at CI time.
 */
final class PluginBaseDerivativeSeparatorTest extends UnitTestCase {

  public function testAllBaseClassesUseDotSeparator(): void {
    $plugin_dir = realpath(__DIR__ . '/../../../../../src/Plugin');
    self::assertNotFalse($plugin_dir, 'src/Plugin directory exists.');

    $base_files = glob($plugin_dir . '/*Base.php');
    self::assertNotEmpty($base_files, 'Found at least one *Base.php class.');

    foreach ($base_files as $file) {
      $class = 'Drupal\\mcp_server\\Plugin\\' . basename($file, '.php');
      self::assertSame(
        '.',
        $class::DERIVATIVE_SEPARATOR,
        sprintf('%s::DERIVATIVE_SEPARATOR must be "."', $class),
      );
    }
  }

}
```

Note: the path traversal `../../../../../src/Plugin` resolves from `tests/src/Unit/Plugin/` up to the module root. Verify by running the test once.

### Kernel Test: DerivativeSeparatorTest

Located at `modules/mcp_server_tool_bridge/tests/src/Kernel/DerivativeSeparatorTest.php`.

Skeleton:

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use Mcp\Capability\Validator\NameValidator;

/**
 * Confirms the bridge deriver emits MCP-valid derivative plugin IDs.
 */
final class DerivativeSeparatorTest extends KernelTestBase {

  protected static $modules = [
    // Add the minimum module set; inspect mcp_server.info.yml and
    // mcp_server_tool_bridge.info.yml plus the bridge entity's config schema
    // for hard requirements (likely 'system', 'user', maybe 'tool').
    'mcp_server',
    'mcp_server_tool_bridge',
    // …add others as required by config entity install.
  ];

  protected function setUp(): void {
    parent::setUp();
    // Install entity schemas / config required by the bridge.
    $this->installEntitySchema('mcp_tool_config');
    $this->installConfig(['mcp_server', 'mcp_server_tool_bridge']);
  }

  public function testDeriverEmitsDotSeparatedIds(): void {
    // Create one bridge config entity. Inspect McpToolConfig::baseFieldDefinitions()
    // (or the config schema) to fill required fields.
    $entity = McpToolConfig::create([
      'id' => 'test_tool',
      // …required fields per the entity definition.
    ]);
    $entity->save();

    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    // Force fresh discovery in case definitions were cached during install.
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $derivative_keys = array_filter(
      array_keys($definitions),
      static fn (string $key): bool => str_contains($key, '.') || str_contains($key, ':'),
    );
    self::assertNotEmpty($derivative_keys, 'Bridge deriver produced at least one derivative ID.');

    foreach ($derivative_keys as $key) {
      self::assertStringNotContainsString(':', $key, sprintf('Derivative key %s must not contain ":"', $key));
      self::assertStringContainsString('.', $key, sprintf('Derivative key %s must contain "."', $key));
      self::assertTrue(
        NameValidator::isValid($key),
        sprintf('Derivative key %s must be a valid MCP name', $key),
      );
    }
  }

}
```

**Important caveats** for the implementer:

- Read `modules/mcp_server_tool_bridge/src/Entity/McpToolConfig.php` to determine the actual entity class name and required fields. The skeleton above is illustrative — adjust class name and field set to match reality.
- Inspect `modules/mcp_server_tool_bridge/mcp_server_tool_bridge.info.yml` for module dependencies (e.g., the `tool` module). Add any listed there to `$modules` in the test.
- If `installEntitySchema('mcp_tool_config')` errors with "not a content entity", swap to `installConfig()` only (config entities don't need a schema install).
- If `NameValidator::isValid()` is not a static method in `mcp/sdk ^0.4.0`, instantiate the validator and call the appropriate method. Confirm by searching `vendor/mcp/sdk/src/Capability/Validator/NameValidator.php`.
- Do NOT include framework-level assertions (e.g., "definitions array is non-empty for the base plugin"). Stay focused on the dot-separator contract.

### Run

```
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/src/Unit/Plugin/PluginBaseDerivativeSeparatorTest.php
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/src/Kernel/DerivativeSeparatorTest.php
```

Then the full project test suite to catch regressions:

```
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/
```

Note that pre-existing `echo:echo` / `content_lookup:content_lookup` warnings remain (plan 38 deletes the code that emits them) — do NOT add a test that asserts they are gone.

</details>
