---
id: 1
group: "definition-classes"
dependencies: []
status: "completed"
created: 2026-04-29
skills:
  - drupal-backend
---

# Create Typed Plugin Definition Classes

## Objective

Introduce one typed `*Definition` class per plugin attribute under
`src/Definition/`. Each class implements
`Drupal\Component\Plugin\Definition\PluginDefinitionInterface`, exposes the
metadata as `public readonly` properties, and overrides `get()` so that
`AttributeBase::get()` returns the typed object itself instead of a generated
array. No consumers are modified in this task: it only adds the new files
that subsequent tasks will wire up.

## Skills Required

- **drupal-backend**: PHP 8.3 readonly classes, Drupal's
  `PluginDefinitionInterface`, `AttributeBase` semantics.

## Acceptance Criteria

- [ ] `src/Definition/ToolDefinition.php` exists with all tool metadata
      properties and a `withDerivative()` immutable copy helper.
- [ ] `src/Definition/ResourceProviderDefinition.php` exists.
- [ ] `src/Definition/ResourceTemplateProviderDefinition.php` exists.
- [ ] `src/Definition/NotificationDefinition.php` exists.
- [ ] `src/Definition/PromptArgumentCompletionProviderDefinition.php` exists.
- [ ] Each class implements `PluginDefinitionInterface` (`id()`,
      `getClass()`, `setClass()`, `getProvider()`).
- [ ] Each class overrides `get(): static` to return `$this`.
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` reports no
      new errors compared to the current baseline (these classes are not yet
      consumed, so they should not introduce errors).
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice
      web/modules/contrib/mcp_server/src/Definition/` reports no errors.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- PHP 8.3, `declare(strict_types=1);`.
- Implement `Drupal\Component\Plugin\Definition\PluginDefinitionInterface`
  (only `id()`, `getClass()`, `setClass($class)`, `getProvider()` — none of
  these have declared return types in the interface, so we can keep
  AttributeBase's signatures).
- Properties must be `public readonly` so the cache layer can serialise them
  and consumers can read without getters.
- Extend `Drupal\Component\Plugin\Attribute\AttributeBase` so that the
  attribute classes (which currently extend `AttributeBase`) can extend our
  new definition classes instead. (Inheritance chain: attribute → definition →
  AttributeBase.)
- Override `public function get(): static { return $this; }` so attribute
  discovery stores the object verbatim rather than the default array
  produced by `get_object_vars()`.
- Implement `public function id(): string { return $this->id; }` (the
  `$id` property is declared on `AttributeBase`).
- Provide a clear `withDerivative()` method on `ToolDefinition` only; the
  other definition classes don't need it.

## Input Dependencies

None. This task is the foundation.

## Output Artifacts

- Five new PHP files under `web/modules/contrib/mcp_server/src/Definition/`.
- These will be consumed by tasks 2, 3, 4 (attribute migrations) and the
  documentation update in task 5.

## Implementation Notes

<details>
<summary>Detailed implementation guide</summary>

### File 1: `src/Definition/ToolDefinition.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Component\Plugin\Definition\PluginDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Typed plugin definition for Tool plugins.
 *
 * Carries all metadata the MCP server runtime needs to register a tool
 * with the SDK builder. Derivative-only fields (toolId, mcpToolConfigId)
 * default to NULL on attribute-emitted instances and are populated by
 * derivers via withDerivative().
 */
abstract class ToolDefinition extends AttributeBase implements PluginDefinitionInterface {

  /**
   * Constructs a ToolDefinition.
   */
  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
    public readonly ?string $deriver = NULL,
    public readonly array $inputSchema = [],
    public readonly ?array $outputSchema = NULL,
    public readonly bool $readOnly = FALSE,
    public readonly bool $destructive = TRUE,
    public readonly bool $idempotent = FALSE,
    public readonly bool $openWorld = TRUE,
    public readonly ?string $toolId = NULL,
    public readonly ?string $mcpToolConfigId = NULL,
  ) {
    parent::__construct($id);
  }

  /**
   * Returns the plugin id (PluginDefinitionInterface contract).
   */
  public function id(): string {
    return $this->getId();
  }

  /**
   * Returns the typed object itself for attribute discovery.
   *
   * Overrides AttributeBase::get(), which would otherwise convert the
   * attribute to an array via get_object_vars().
   */
  public function get(): static {
    return $this;
  }

  /**
   * Returns a clone with derivative-specific fields populated.
   *
   * @param string $derivativeId
   *   The derivative ID; appended to the base id with the dot separator
   *   inside the deriver, so this method only sets the metadata fields
   *   that derivatives need to override.
   * @param string|null $toolId
   *   The Tool API tool ID this derivative wraps.
   * @param string|null $mcpToolConfigId
   *   The McpToolConfig entity id this derivative wraps.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string|null $description
   *   Optional description override (string accepted because deriver may
   *   build it from config).
   * @param array|null $inputSchema
   *   Optional inputSchema override.
   * @param bool|null $destructive
   *   Optional destructive flag override.
   *
   * @return static
   */
  public function withDerivative(
    string $derivativeId,
    ?string $toolId = NULL,
    ?string $mcpToolConfigId = NULL,
    TranslatableMarkup|string|null $description = NULL,
    ?array $inputSchema = NULL,
    ?bool $destructive = NULL,
  ): static {
    // Use TranslatableMarkup wrapper for plain string descriptions so the
    // typed property contract stays uniform.
    $resolved_description = $description instanceof TranslatableMarkup
      ? $description
      : ($description !== NULL
        ? new TranslatableMarkup('@text', ['@text' => $description])
        : $this->description);

    $clone = new static(
      id: $this->getId() . '.' . $derivativeId,
      label: $this->label,
      description: $resolved_description,
      module_dependencies: $this->module_dependencies,
      deriver: NULL,
      inputSchema: $inputSchema ?? $this->inputSchema,
      outputSchema: $this->outputSchema,
      readOnly: $this->readOnly,
      destructive: $destructive ?? $this->destructive,
      idempotent: $this->idempotent,
      openWorld: $this->openWorld,
      toolId: $toolId ?? $this->toolId,
      mcpToolConfigId: $mcpToolConfigId ?? $this->mcpToolConfigId,
    );
    // Carry class/provider over (set by discovery on the base attribute).
    $clone->setClass($this->getClass());
    if ($this->getProvider() !== NULL) {
      $clone->setProvider($this->getProvider());
    }
    return $clone;
  }

}
```

Note: `ToolDefinition` is `abstract` (not `final`) because the `Tool` attribute
must be able to extend it. Same convention applies to the other definition
classes in this task.

### File 2: `src/Definition/ResourceProviderDefinition.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Component\Plugin\Definition\PluginDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Typed plugin definition for ResourceProvider plugins.
 */
abstract class ResourceProviderDefinition extends AttributeBase implements PluginDefinitionInterface {

  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
    public readonly array $module_dependencies = [],
  ) {
    parent::__construct($id);
  }

  public function id(): string {
    return $this->getId();
  }

  public function get(): static {
    return $this;
  }

}
```

### File 3: `src/Definition/ResourceTemplateProviderDefinition.php`

Identical shape to `ResourceProviderDefinition`, namespaced + named for
template providers. Copy the file and rename class to
`ResourceTemplateProviderDefinition`.

### File 4: `src/Definition/NotificationDefinition.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Component\Plugin\Definition\PluginDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Typed plugin definition for Notification provider plugins.
 */
abstract class NotificationDefinition extends AttributeBase implements PluginDefinitionInterface {

  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly ?TranslatableMarkup $description = NULL,
  ) {
    parent::__construct($id);
  }

  public function id(): string {
    return $this->getId();
  }

  public function get(): static {
    return $this;
  }

}
```

### File 5: `src/Definition/PromptArgumentCompletionProviderDefinition.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Definition;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Component\Plugin\Definition\PluginDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Typed plugin definition for PromptArgumentCompletionProvider plugins.
 */
abstract class PromptArgumentCompletionProviderDefinition extends AttributeBase implements PluginDefinitionInterface {

  public function __construct(
    string $id,
    public readonly TranslatableMarkup $label,
    public readonly TranslatableMarkup $description,
  ) {
    parent::__construct($id);
  }

  public function id(): string {
    return $this->getId();
  }

  public function get(): static {
    return $this;
  }

}
```

### Verification commands

```bash
cd /var/www/html
ls -la web/modules/contrib/mcp_server/src/Definition/
vendor/bin/phpstan analyse web/modules/contrib/mcp_server/
vendor/bin/phpcs --standard=Drupal,DrupalPractice \
  web/modules/contrib/mcp_server/src/Definition/
```

The classes are not yet referenced anywhere, so the existing test suite
should still pass unchanged after this task.

</details>
