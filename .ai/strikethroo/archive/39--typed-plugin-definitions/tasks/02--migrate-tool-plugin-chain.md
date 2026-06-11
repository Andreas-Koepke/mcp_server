---
id: 2
group: "tool-migration"
dependencies: [1]
status: "completed"
created: 2026-04-29
skills:
  - drupal-backend
  - phpunit
---

# Migrate the Tool Plugin Chain to Typed Definitions

## Objective

Wire the entire Tool plugin chain to the new `ToolDefinition` typed object
created in Task 1. Make the `Tool` attribute extend `ToolDefinition`, replace
all `$pluginDefinition['key']` reads in `ToolPluginBase` with typed property
access, delete the `ToolRegistration` DTO together with the
`ToolPluginInterface::getRegistration()`,
`ToolPluginManager::getRegistrations()` and `ToolPluginManager::getTool()`
methods, migrate `McpServerFactory::registerTools()` to consume typed
definitions (with name/duplicate validation moved inline), update the
`ToolApi` plugin in `mcp_server_tool_bridge` to drop its
`getRegistration()` override and read `tool_id` typed-property style, and
have `McpToolConfigDeriver` emit `ToolDefinition` instances via
`withDerivative()`. Update the two affected kernel tests
(`ToolApiRegistrationTest`, `McpToolConfigDeriverTest`) to assert the typed
shape.

## Skills Required

- **drupal-backend**: Drupal plugin manager, deriver, attribute discovery, and
  `mcp/sdk` `Server\Builder` integration.
- **phpunit**: kernel test updates to match the new typed contract.

## Acceptance Criteria

- [ ] `src/Plugin/ToolRegistration.php` is deleted; the symbol does not appear
      anywhere in `web/modules/contrib/mcp_server/`.
- [ ] `src/Plugin/ToolPluginInterface.php` no longer declares
      `getRegistration()` and no longer imports `ToolRegistration`.
- [ ] `src/Plugin/ToolPluginBase.php` no longer defines `getRegistration()`,
      no longer imports `ToolRegistration`, and reads `label`, `description`,
      and `module_dependencies` via typed property access.
- [ ] `src/Plugin/ToolPluginManager.php` no longer declares
      `getRegistrations()` or `getTool()`; `createInstance()` reads
      `$plugin_definition->getClass()` (typed access) instead of
      `$plugin_definition['class']`.
- [ ] `src/Attribute/Tool.php` extends `Drupal\mcp_server\Definition\ToolDefinition`
      and forwards its constructor arguments to the parent.
- [ ] `src/McpServerFactory.php::registerTools()` iterates
      `$this->toolPluginManager->getDefinitions()`, calls `createInstance()`
      itself, validates the tool name with the MCP `NameValidator` regex,
      logs and skips duplicate names, and reads `inputSchema`, `outputSchema`,
      `readOnly`, `destructive`, `idempotent`, `openWorld`, `label`,
      `description`, and `id` from the typed `ToolDefinition`.
- [ ] `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php` no longer
      defines `getRegistration()`, no longer imports `ToolRegistration` or
      `McpToolConfig`, and reads `tool_id` via
      `$this->pluginDefinition->toolId`.
- [ ] `modules/mcp_server_tool_bridge/src/Plugin/Derivative/McpToolConfigDeriver.php`
      returns `ToolDefinition` instances built with
      `$base_plugin_definition->withDerivative(...)`. The deriver no longer
      manually merges `+ $base_plugin_definition` arrays.
- [ ] `modules/mcp_server_tool_bridge/tests/src/Kernel/ToolApiRegistrationTest.php`
      no longer references `ToolRegistration`, no longer asserts on
      `configEntity`, asserts that the resolved definition is a
      `ToolDefinition`, and checks `mcpToolConfigId === 'my_tool'` and
      `toolId === 'mcp_server_test:example'`.
- [ ] `modules/mcp_server_tool_bridge/tests/src/Kernel/McpToolConfigDeriverTest.php`
      asserts on typed property access (`$def->toolId`, `$def->mcpToolConfigId`,
      `$def->inputSchema`, `$def->destructive`) instead of array keys.
- [ ] `vendor/bin/phpunit
      web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/`
      passes.
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes.
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` reports
      no new errors.
- [ ] `grep -rn "ToolRegistration"
      web/modules/contrib/mcp_server/src
      web/modules/contrib/mcp_server/modules
      web/modules/contrib/mcp_server/tests
      --include="*.php"` returns zero results.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- This task assumes Task 1 already created `Drupal\mcp_server\Definition\ToolDefinition`
  with the constructor signature, `withDerivative()` helper, `id()`, and `get(): static`
  override.
- Preserve the existing MCP tool name validation regex
  (`/^[a-zA-Z0-9_.\-]{1,64}$/`) and the duplicate-name handling. Move both
  into a private validator inside `McpServerFactory::registerTools()`.
- `EchoTool` and `ContentLookupTool` have no plugin-definition array reads
  beyond what's in the base class, so they need no edits — verify this with
  grep before claiming the task done.
- `ToolApi::isEnabled()` still returns `TRUE`; do not change that contract.
- Leave the `Mcp\Schema\ToolAnnotations` import + construction in the factory;
  only its argument source changes (typed properties instead of array keys).

## Input Dependencies

- Task 1 must have produced `src/Definition/ToolDefinition.php` with the
  agreed constructor signature and `withDerivative()` method. This task
  imports and extends/uses that class throughout.

## Output Artifacts

- `Tool` attribute now extends `ToolDefinition`; the typed object reaches
  every Tool consumer.
- `ToolRegistration` and the registration-manager methods are gone.
- `McpServerFactory::registerTools()` reads typed definitions.
- The two affected tests assert against the typed shape.

## Implementation Notes

<details>
<summary>Detailed implementation guide</summary>

### Step 1 — Make `Tool` extend `ToolDefinition`

Edit `src/Attribute/Tool.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\ToolDefinition;

/**
 * Defines a Tool plugin attribute.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Tool extends ToolDefinition {

  public function __construct(
    string $id,
    TranslatableMarkup $label,
    TranslatableMarkup $description,
    array $module_dependencies = [],
    ?string $deriver = NULL,
    array $inputSchema = [],
    ?array $outputSchema = NULL,
    bool $readOnly = FALSE,
    bool $destructive = TRUE,
    bool $idempotent = FALSE,
    bool $openWorld = TRUE,
  ) {
    parent::__construct(
      id: $id,
      label: $label,
      description: $description,
      module_dependencies: $module_dependencies,
      deriver: $deriver,
      inputSchema: $inputSchema,
      outputSchema: $outputSchema,
      readOnly: $readOnly,
      destructive: $destructive,
      idempotent: $idempotent,
      openWorld: $openWorld,
      // Derivative-only fields default to NULL on attribute-emitted instances.
      toolId: NULL,
      mcpToolConfigId: NULL,
    );
  }

}
```

### Step 2 — Update `ToolPluginInterface`

Edit `src/Plugin/ToolPluginInterface.php`:

- Remove the `use Drupal\mcp_server\Plugin\ToolRegistration;` line (if any).
- Remove the entire `getRegistration(): ToolRegistration;` method declaration
  including its docblock.
- Keep `getTitle()`, `getDescription()`, `getDependencies()`,
  `checkAccess()`, `checkToolAccess()`, `getConfiguration()`,
  `setConfiguration()`, `isEnabled()` unchanged.

### Step 3 — Update `ToolPluginBase`

Edit `src/Plugin/ToolPluginBase.php`:

- Remove `use Drupal\mcp_server\Plugin\ToolRegistration;`.
- Remove the entire `getRegistration(): ToolRegistration` method.
- Replace `$this->pluginDefinition['label']` with
  `$this->pluginDefinition->label`.
- Replace `$this->pluginDefinition['description'] ?? NULL` with
  `$this->pluginDefinition->description`.
- Replace `$this->pluginDefinition['module_dependencies'] ?? []` with
  `$this->pluginDefinition->module_dependencies`.
- Add a `@param \Drupal\mcp_server\Definition\ToolDefinition $plugin_definition`
  in the docblock for the constructor (the runtime parameter is still
  `mixed` because Drupal's plugin layer types it that way).
- `getInputSchema()`/`getOutputSchema()` already return NULL — leave them.

### Step 4 — Update `ToolPluginManager`

Edit `src/Plugin/ToolPluginManager.php`:

- Remove the entire `getRegistrations()` method including its iterable
  generator body, validation regex, and `seen` deduplication logic.
- Remove the entire `getTool()` method.
- In `createInstance()`, replace
  `$plugin_class = $plugin_definition['class'];` with
  `$plugin_class = $plugin_definition->getClass();`.
- The `LoggerInterface` constructor argument is still needed by `getRegistrations()`'s
  callers — but after deletion, only the manager itself no longer logs.
  **Keep** `$this->logger` in the constructor for now: there's no other
  caller of it removed, but if PHPStan flags `unused property`, suppress
  the property in the constructor. Verify with PHPStan after the edit;
  if no warnings, leave it. If warnings appear, drop the `LoggerInterface`
  injection from the constructor and the `mcp_server.services.yml`.
- Remove the `use Drupal\mcp_server\Plugin\ToolRegistration;` import if
  present.
- Update PHPDoc on `getDefinitions()`/`getAvailableDefinitions()` (if you
  want, optional) to declare `@return array<string, \Drupal\mcp_server\Definition\ToolDefinition>`.

### Step 5 — Delete `src/Plugin/ToolRegistration.php`

```bash
rm web/modules/contrib/mcp_server/src/Plugin/ToolRegistration.php
```

### Step 6 — Migrate `McpServerFactory::registerTools()`

Edit `src/McpServerFactory.php`:

```php
private function registerTools(Builder $builder): void {
  $seen = [];
  $valid_pattern = '/^[a-zA-Z0-9_.\-]{1,64}$/';

  foreach ($this->toolPluginManager->getDefinitions() as $plugin_id => $definition) {
    try {
      $plugin = $this->toolPluginManager->createInstance($plugin_id);
      if (!$plugin instanceof \Drupal\mcp_server\Plugin\ToolPluginInterface) {
        continue;
      }
      if (!$plugin->isEnabled()) {
        continue;
      }

      $name = (string) $definition->id();
      if (!preg_match($valid_pattern, $name)) {
        $this->logger->warning(
          'Skipping tool "@name" from plugin "@id": name is not valid per MCP NameValidator.',
          ['@name' => $name, '@id' => $plugin_id]
        );
        continue;
      }
      if (isset($seen[$name])) {
        $this->logger->warning(
          'Duplicate MCP tool name "@name" from plugin "@new" ignored; already registered by "@existing".',
          ['@name' => $name, '@new' => $plugin_id, '@existing' => $seen[$name]]
        );
        continue;
      }
      $seen[$name] = $plugin_id;

      $annotations = new ToolAnnotations(
        readOnlyHint: $definition->readOnly,
        destructiveHint: $definition->destructive,
        idempotentHint: $definition->idempotent,
        openWorldHint: $definition->openWorld,
      );

      $builder->addTool(
        handler: $plugin,
        name: $name,
        title: (string) $definition->label,
        description: (string) $definition->description,
        inputSchema: $definition->inputSchema,
        outputSchema: $definition->outputSchema,
        annotations: $annotations,
      );
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to register tool "@id": @message',
        ['@id' => $plugin_id, '@message' => $e->getMessage()]
      );
    }
  }
}
```

(Adjust namespacing/imports — `Drupal\mcp_server\Plugin\ToolPluginInterface`
is already imported, so the explicit FQCN above can be replaced with
`ToolPluginInterface::class` style if you prefer.)

### Step 7 — Migrate `McpToolConfigDeriver`

Edit
`modules/mcp_server_tool_bridge/src/Plugin/Derivative/McpToolConfigDeriver.php`:

Replace the `getDerivativeDefinitions()` body so the typed
`ToolDefinition` is cloned via `withDerivative()`:

```php
public function getDerivativeDefinitions($base_plugin_definition): array {
  $this->derivatives = [];
  // Defensive: the deriver only operates on typed ToolDefinition base
  // definitions emitted by the new typed attribute discovery.
  if (!$base_plugin_definition instanceof \Drupal\mcp_server\Definition\ToolDefinition) {
    return [];
  }
  $storage = $this->entityTypeManager->getStorage('mcp_tool_config');

  foreach ($storage->loadMultiple() as $config) {
    if (!$config->status()) {
      continue;
    }
    $id = $config->id();
    $tool_id = $config->getToolId();

    try {
      $tool_definition = $this->toolManager->getDefinition($tool_id, FALSE);
    }
    catch (\Exception) {
      continue;
    }
    if (!$tool_definition instanceof ToolDefinition) {
      continue;
    }

    $description = $config->getDescription()
      ?? (string) $tool_definition->getDescription();

    $this->derivatives[$id] = $base_plugin_definition->withDerivative(
      derivativeId: $id,
      toolId: $tool_id,
      mcpToolConfigId: $id,
      description: $description,
      inputSchema: $this->convertToMcpSchema($tool_definition),
      destructive: $tool_definition->isDestructive(),
    );
  }

  return $this->derivatives;
}
```

Note: there is a name collision — the deriver imports
`Drupal\tool\Tool\ToolDefinition` and the new
`Drupal\mcp_server\Definition\ToolDefinition`. Resolve via aliasing:

```php
use Drupal\mcp_server\Definition\ToolDefinition as McpToolDefinition;
use Drupal\tool\Tool\ToolDefinition;
```

…and use `McpToolDefinition` in the type hint above. Adjust the
`if (!$base_plugin_definition instanceof McpToolDefinition)` line to match.

### Step 8 — Update `ToolApi` plugin

Edit `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`:

- Remove the `use Drupal\mcp_server\Plugin\ToolRegistration;` import.
- Remove the `use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;` import
  (no longer used after dropping `getRegistration()`).
- Remove the entire `getRegistration(): ToolRegistration` method.
- Remove the `EntityTypeManagerInterface` constructor argument and `$entityTypeManager`
  property — they were only needed by the deleted `getRegistration()` override.
  Update `create()` to drop the `$container->get('entity_type.manager')` call.
- In `execute()`, replace
  `$tool_id = $this->pluginDefinition['tool_id'] ?? NULL;` with
  `$tool_id = $this->pluginDefinition->toolId;`.
- Verify the `EntityTypeManagerInterface` import is no longer needed; remove
  it if so.

### Step 9 — Update `ToolApiRegistrationTest`

Edit
`modules/mcp_server_tool_bridge/tests/src/Kernel/ToolApiRegistrationTest.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ToolApi derivative registration via McpToolConfig entities.
 *
 * @group mcp_server_tool_bridge
 */
#[RunTestsInSeparateProcesses]
final class ToolApiRegistrationTest extends KernelTestBase {

  protected static $modules = [
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_test',
    'tool',
    'user',
    'system',
  ];

  public function testToolApiRegistration(): void {
    $this->assertDerivativeDefinitionShape();
    $this->assertDerivativeDefinitionIsTyped();
  }

  private function assertDerivativeDefinitionShape(): void {
    McpToolConfig::create([
      'id' => 'my_tool',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ])->save();

    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $this->assertArrayHasKey('tool_api.my_tool', $definitions);
    $def = $definitions['tool_api.my_tool'];
    $this->assertInstanceOf(ToolDefinition::class, $def);
    $this->assertSame('my_tool', $def->mcpToolConfigId);
    $this->assertNotEmpty($def->inputSchema);
    $this->assertArrayHasKey('properties', $def->inputSchema);
    $this->assertArrayHasKey('message', $def->inputSchema['properties']);
  }

  private function assertDerivativeDefinitionIsTyped(): void {
    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $this->assertArrayHasKey('tool_api.my_tool', $definitions);
    $def = $definitions['tool_api.my_tool'];
    $this->assertInstanceOf(ToolDefinition::class, $def);
    $this->assertSame('mcp_server_test:example', $def->toolId);
    $this->assertSame('my_tool', $def->mcpToolConfigId);
  }

}
```

### Step 10 — Update `McpToolConfigDeriverTest`

Edit
`modules/mcp_server_tool_bridge/tests/src/Kernel/McpToolConfigDeriverTest.php`
to use typed property access:

In `assertDerivativeEmittedForEnabledConfig()` replace:
```php
$this->assertSame('mcp_server_test:example', $def['tool_id'] ?? NULL);
$this->assertSame('derive_me', $def['mcp_tool_config_id'] ?? NULL);
$this->assertNotEmpty($def['inputSchema'] ?? []);
$this->assertArrayHasKey('readOnly', $def);
$this->assertArrayHasKey('destructive', $def);
```
with:
```php
$this->assertInstanceOf(\Drupal\mcp_server\Definition\ToolDefinition::class, $def);
$this->assertSame('mcp_server_test:example', $def->toolId);
$this->assertSame('derive_me', $def->mcpToolConfigId);
$this->assertNotEmpty($def->inputSchema);
$this->assertFalse($def->readOnly);
// destructive is bool; mcp_server_test:example is non-destructive
// per ExampleTool.
$this->assertIsBool($def->destructive);
```

### Verification

After all edits, run from `/var/www/html`:

```bash
grep -rn "ToolRegistration" web/modules/contrib/mcp_server/ \
  --include="*.php" || echo "no matches — good"

vendor/bin/phpstan analyse web/modules/contrib/mcp_server/

vendor/bin/phpunit \
  web/modules/contrib/mcp_server/tests/ \
  web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/

vendor/bin/phpcs --standard=Drupal,DrupalPractice \
  web/modules/contrib/mcp_server/src/ \
  web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/src/
```

</details>
