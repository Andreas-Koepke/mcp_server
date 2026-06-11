---
id: 3
group: "resource-migration"
dependencies: [1]
status: "completed"
created: 2026-04-29
skills:
  - drupal-backend
  - phpunit
---

# Migrate Resource and Resource-Template Provider Chains to Typed Definitions

## Objective

Wire `ResourceProvider` and `ResourceTemplateProvider` plugin chains to the
typed `ResourceProviderDefinition` and `ResourceTemplateProviderDefinition`
classes from Task 1. Make the two attributes extend their typed definition
classes, replace `$pluginDefinition['key']` reads in
`ResourceProviderBase`/`ResourceTemplateProviderBase` with typed property
access, switch the two managers' `createInstance()` to typed `getClass()`,
and update the shared admin form
(`mcp_server_ui/src/Form/ResourcePluginSettingsFormBase`) to read typed
properties from the definitions it iterates. Update the two affected tests
(`ResourceTemplateProviderSystemTest::testPluginDiscovery` and
`ResourceProviderRegistrationTest::assertProviderDiscovered`) to match.

## Skills Required

- **drupal-backend**: Drupal plugin manager and form API.
- **phpunit**: kernel test assertion updates.

## Acceptance Criteria

- [ ] `src/Attribute/ResourceProvider.php` extends
      `Drupal\mcp_server\Definition\ResourceProviderDefinition`.
- [ ] `src/Attribute/ResourceTemplateProvider.php` extends
      `Drupal\mcp_server\Definition\ResourceTemplateProviderDefinition`.
- [ ] `src/Plugin/ResourceProviderBase.php` reads `id`, `label`,
      `description`, `module_dependencies` via typed property access.
- [ ] `src/Plugin/ResourceTemplateProviderBase.php` reads the same fields via
      typed property access.
- [ ] `src/Plugin/ResourceProviderManager.php` and
      `src/Plugin/ResourceTemplateProviderManager.php` use
      `$plugin_definition->getClass()` (or `->class` if that's where you
      kept it) instead of `$plugin_definition['class']` in
      `createInstance()`.
- [ ] `modules/mcp_server_ui/src/Form/ResourcePluginSettingsFormBase.php`
      reads `$definition->label`, `$definition->description`,
      `$definition->module_dependencies` instead of array keys.
- [ ] `tests/src/Kernel/Plugin/ResourceProviderRegistrationTest.php::assertProviderDiscovered`
      asserts on `$definitions['test_resource']->id` (typed access) instead
      of `$definitions['test_resource']['id']`.
- [ ] `modules/mcp_server_examples/tests/src/Kernel/ResourceTemplateProviderSystemTest.php::testPluginDiscovery`
      asserts on typed property access for `id`, `label`,
      `module_dependencies`.
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes.
- [ ] `vendor/bin/phpunit
      web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/`
      passes.
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` reports
      no new errors.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice
      web/modules/contrib/mcp_server/` reports no new violations.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Task 1 must have produced `ResourceProviderDefinition` and
  `ResourceTemplateProviderDefinition`.
- Both definition classes carry the same fields (`id`, `label`,
  `description`, `module_dependencies`); their attributes accept those four
  arguments and forward them to `parent::__construct()`.
- `ResourcePluginSettingsFormBase` is shared by both Resource and Template
  forms (same base class, two manager subclasses), so a single typed
  rewrite there covers both UIs.
- Concrete plugin classes (`ContentTypeListResource`,
  `ContentEntityResourceTemplate`, `mcp_server_test` test resource) read no
  raw plugin-definition keys today (their constructors use injected
  services); confirm with grep before claiming the task done.

## Input Dependencies

- Task 1: typed definition classes for ResourceProvider and
  ResourceTemplateProvider.

## Output Artifacts

- Two attributes now produce typed definition objects.
- Two plugin bases and two managers read typed properties.
- The shared admin form reads typed properties.
- The two tests assert against the typed shape.

## Implementation Notes

<details>
<summary>Detailed implementation guide</summary>

### Step 1 — `Tool` extension already in Task 2; here, edit `ResourceProvider`

Edit `src/Attribute/ResourceProvider.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\ResourceProviderDefinition;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ResourceProvider extends ResourceProviderDefinition {

  public function __construct(
    string $id,
    TranslatableMarkup $label,
    TranslatableMarkup $description,
    array $module_dependencies = [],
  ) {
    parent::__construct(
      id: $id,
      label: $label,
      description: $description,
      module_dependencies: $module_dependencies,
    );
  }

}
```

### Step 2 — Edit `ResourceTemplateProvider`

Same shape — replace `extends AttributeBase` with
`extends ResourceTemplateProviderDefinition`, drop the `public readonly`
property declarations from the constructor parameter list, and forward all
four to `parent::__construct()`. Update the namespace import.

### Step 3 — Update `ResourceProviderBase`

In `src/Plugin/ResourceProviderBase.php`:

- `getResourceType()` → `return $this->pluginDefinition->getId();`
  (or `->id` since we declare it `readonly` on the parent — both work; prefer
  `->getId()` because `id` is declared on `AttributeBase` as protected
  readonly and not exposed as a public property; use the `id()` typed
  method we added).
- `getTitle()` → `return $this->pluginDefinition->label;`.
- `getDescription()` → `return $this->pluginDefinition->description;`.
- `getDependencies()` → `return $this->pluginDefinition->module_dependencies;`.

Adjust the `mixed` typed `$plugin_definition` constructor parameter
docblock to mention `\Drupal\mcp_server\Definition\ResourceProviderDefinition`.

### Step 4 — Update `ResourceTemplateProviderBase`

Mirror Step 3 with `ResourceTemplateProviderDefinition`.

### Step 5 — Update both managers' `createInstance()`

In `ResourceProviderManager::createInstance()` and
`ResourceTemplateProviderManager::createInstance()` change:

```php
$plugin_class = $plugin_definition['class'];
```

to:

```php
$plugin_class = $plugin_definition->getClass();
```

`is_callable([$plugin_class, 'create'])` works the same way regardless of
how the class string was sourced.

### Step 6 — Update the admin form

In `modules/mcp_server_ui/src/Form/ResourcePluginSettingsFormBase.php`,
inside the `foreach ($definitions as $plugin_id => $definition)` loop:

```php
$form['plugins'][$plugin_id] = [
  '#type' => 'details',
  '#title' => $definition->label,
  '#open' => $plugin_config['enabled'] ?? FALSE,
];

if ($definition->description !== NULL) {
  $form['plugins'][$plugin_id]['description'] = [
    '#type' => 'markup',
    '#markup' => '<p>' . $definition->description . '</p>',
  ];
}

// …

$dependencies = $definition->module_dependencies;
```

The `$definition->description` cannot be `NULL` for these two definition
classes (both make it required), so the `!== NULL` check can be replaced by
an `(string) $definition->description` cast or a strlen check if the
existing template needs an empty-string skip. Match whatever makes the
existing test/UX happy.

### Step 7 — Update `ResourceProviderRegistrationTest`

In
`tests/src/Kernel/Plugin/ResourceProviderRegistrationTest.php::assertProviderDiscovered`,
replace:

```php
$this->assertSame('test_resource', $definitions['test_resource']['id']);
```

with:

```php
$this->assertSame('test_resource', $definitions['test_resource']->getId());
```

(using `getId()` keeps it independent of whether `id` is a property or method.)

### Step 8 — Update `ResourceTemplateProviderSystemTest`

In `modules/mcp_server_examples/tests/src/Kernel/ResourceTemplateProviderSystemTest.php::testPluginDiscovery`,
replace:

```php
$plugin_def = $definitions['content_entity'];
$this->assertSame('content_entity', $plugin_def['id']);
$this->assertArrayHasKey('label', $plugin_def);
$this->assertArrayHasKey('module_dependencies', $plugin_def);
$this->assertContains('jsonapi', $plugin_def['module_dependencies']);
```

with:

```php
$plugin_def = $definitions['content_entity'];
$this->assertInstanceOf(
  \Drupal\mcp_server\Definition\ResourceTemplateProviderDefinition::class,
  $plugin_def,
);
$this->assertSame('content_entity', $plugin_def->getId());
$this->assertNotEmpty((string) $plugin_def->label);
$this->assertContains('jsonapi', $plugin_def->module_dependencies);
```

### Verification

```bash
cd /var/www/html

vendor/bin/phpstan analyse web/modules/contrib/mcp_server/

vendor/bin/phpunit \
  web/modules/contrib/mcp_server/tests/ \
  web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/

vendor/bin/phpcs --standard=Drupal,DrupalPractice \
  web/modules/contrib/mcp_server/src/ \
  web/modules/contrib/mcp_server/modules/mcp_server_ui/src/
```

</details>
