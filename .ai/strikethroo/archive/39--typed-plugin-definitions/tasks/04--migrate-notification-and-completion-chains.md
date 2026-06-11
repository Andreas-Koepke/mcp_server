---
id: 4
group: "notification-completion-migration"
dependencies: [1]
status: "completed"
created: 2026-04-29
skills:
  - drupal-backend
---

# Migrate Notification and Prompt-Completion Plugin Chains to Typed Definitions

## Objective

Wire the `Notification` and `PromptArgumentCompletionProvider` chains to the
typed `NotificationDefinition` and `PromptArgumentCompletionProviderDefinition`
classes from Task 1. Make both attributes extend their typed definition,
have both managers use `getClass()` typed access in `createInstance()`,
and update the prompt-argument completion form trait
(`mcp_server_ui/src/Form/PluginSelectionFormTrait`) to read typed
properties from completion-provider definitions.

The two plugin bases (`NotificationProviderBase`,
`PromptArgumentCompletionProviderBase`) currently do **not** read raw
`pluginDefinition[...]` keys (verify this before claiming the task done),
so they need no edits beyond imports.

## Skills Required

- **drupal-backend**: Drupal plugin manager, attribute, and form trait
  edits.

## Acceptance Criteria

- [ ] `src/Attribute/Notification.php` extends
      `Drupal\mcp_server\Definition\NotificationDefinition`.
- [ ] `src/Attribute/PromptArgumentCompletionProvider.php` extends
      `Drupal\mcp_server\Definition\PromptArgumentCompletionProviderDefinition`.
- [ ] `src/Plugin/NotificationProviderManager.php::createInstance()` uses
      `$plugin_definition->getClass()`.
- [ ] `src/Plugin/PromptArgumentCompletionProviderManager.php::createInstance()`
      uses `$plugin_definition->getClass()`.
- [ ] `modules/mcp_server_ui/src/Form/PluginSelectionFormTrait.php` reads
      `$definition->label` and `$definition->getId()` instead of array
      keys when building `$plugin_options`.
- [ ] `vendor/bin/phpunit
      web/modules/contrib/mcp_server/tests/
      web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/
      web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
      passes.
- [ ] `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` reports
      no new errors.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice
      web/modules/contrib/mcp_server/` reports no new violations.
- [ ] `grep -rn "pluginDefinition\['"
      web/modules/contrib/mcp_server/src
      web/modules/contrib/mcp_server/modules
      --include="*.php"` returns zero results in non-test code.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Task 1 must have produced `NotificationDefinition` and
  `PromptArgumentCompletionProviderDefinition`.
- `NotificationDefinition` allows `description` to be `NULL` (matches the
  `Notification` attribute's current optional argument). The other typed
  definitions all require a non-null description.
- `PluginSelectionFormTrait` builds `$plugin_options` for a checkboxes
  element using `$definition['label'] ?? $definition['id']`. With typed
  definitions, the attribute always has `label`, so the fallback is
  superfluous — keep just `(string) $definition->label`.

## Input Dependencies

- Task 1: typed definition classes for Notification and
  PromptArgumentCompletionProvider.

## Output Artifacts

- Two attributes now extend their typed definition.
- Two managers consume typed definitions.
- One UI form trait reads typed properties.

## Implementation Notes

<details>
<summary>Detailed implementation guide</summary>

### Step 1 — Update `Notification` attribute

`src/Attribute/Notification.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\NotificationDefinition;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class Notification extends NotificationDefinition {

  public function __construct(
    string $id,
    TranslatableMarkup $label,
    ?TranslatableMarkup $description = NULL,
  ) {
    parent::__construct(
      id: $id,
      label: $label,
      description: $description,
    );
  }

}
```

### Step 2 — Update `PromptArgumentCompletionProvider` attribute

`src/Attribute/PromptArgumentCompletionProvider.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Definition\PromptArgumentCompletionProviderDefinition;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class PromptArgumentCompletionProvider extends PromptArgumentCompletionProviderDefinition {

  public function __construct(
    string $id,
    TranslatableMarkup $label,
    TranslatableMarkup $description,
  ) {
    parent::__construct(
      id: $id,
      label: $label,
      description: $description,
    );
  }

}
```

### Step 3 — Update `NotificationProviderManager::createInstance`

In `src/Plugin/NotificationProviderManager.php`:

```php
$plugin_class = $plugin_definition->getClass();
```

(Replaces `$plugin_definition['class']`.)

### Step 4 — Update `PromptArgumentCompletionProviderManager::createInstance`

Same change as Step 3.

### Step 5 — Update `PluginSelectionFormTrait`

In `modules/mcp_server_ui/src/Form/PluginSelectionFormTrait.php`, replace:

```php
$plugin_options = array_map(
  static fn(array $definition): string => (string) ($definition['label'] ?? $definition['id']),
  $definitions
);
```

with:

```php
$plugin_options = array_map(
  static fn(\Drupal\mcp_server\Definition\PromptArgumentCompletionProviderDefinition $definition): string
    => (string) $definition->label,
  $definitions
);
```

If type narrowing breaks PHPStan because `getDefinitions()` returns
`array<string, mixed>`, narrow the closure parameter to `mixed` and
cast inside, or add a `@var` PHPDoc on the local. Prefer the typed
closure parameter when possible — that's the whole point of this
refactor.

### Step 6 — Verification

```bash
cd /var/www/html

vendor/bin/phpstan analyse web/modules/contrib/mcp_server/

vendor/bin/phpunit \
  web/modules/contrib/mcp_server/tests/ \
  web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ \
  web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/

vendor/bin/phpcs --standard=Drupal,DrupalPractice \
  web/modules/contrib/mcp_server/src/ \
  web/modules/contrib/mcp_server/modules/mcp_server_ui/src/

# Confirm no remaining array reads on pluginDefinition or definition[…]
# from non-test code.
grep -rn "pluginDefinition\['" \
  web/modules/contrib/mcp_server/src \
  web/modules/contrib/mcp_server/modules \
  --include="*.php" || echo "no matches — good"
```

</details>
