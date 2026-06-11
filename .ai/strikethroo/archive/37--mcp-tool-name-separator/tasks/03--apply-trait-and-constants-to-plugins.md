---
id: 3
group: "plugin-managers"
dependencies: [2]
status: "completed"
created: 2026-04-26
skills:
  - drupal-backend
  - php
---
# Apply trait and override DERIVATIVE_SEPARATOR across all mcp_server plugins

## Objective

Wire `DotDerivativeSeparatorTrait` into every `mcp_server` plugin manager and declare `const DERIVATIVE_SEPARATOR = '.'` on every `mcp_server` plugin base class. Encoding (decorator) and introspection (`PluginBase::getBaseId()` / `getDerivativeId()`) must agree on the dot separator.

## Skills Required

- `drupal-backend` — knowledge of `DefaultPluginManager` extension and `PluginBase::DERIVATIVE_SEPARATOR`.
- `php` — trait composition with `final` classes, class constants.

## Acceptance Criteria

- [ ] Each of the 5 manager files `use`s `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` inside the class body:
  - `src/Plugin/ToolPluginManager.php`
  - `src/Plugin/ResourceProviderManager.php`
  - `src/Plugin/ResourceTemplateProviderManager.php`
  - `src/Plugin/NotificationProviderManager.php`
  - `src/Plugin/PromptArgumentCompletionProviderManager.php`
- [ ] Each of the 5 base class files declares `public const DERIVATIVE_SEPARATOR = '.';`:
  - `src/Plugin/ToolPluginBase.php`
  - `src/Plugin/ResourceProviderBase.php`
  - `src/Plugin/ResourceTemplateProviderBase.php`
  - `src/Plugin/NotificationProviderBase.php`
  - `src/Plugin/PromptArgumentCompletionProviderBase.php`
- [ ] Each manager file imports `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` via a `use` statement at the top of the file.
- [ ] No manager loses its `final` modifier (traits are compatible with `final`).
- [ ] `phpcs --standard=Drupal,DrupalPractice` and `phpstan analyse` are green for the modified files.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- The `use DotDerivativeSeparatorTrait;` statement goes inside the class body, BEFORE constructors and methods.
- The `const DERIVATIVE_SEPARATOR = '.';` declaration goes near the top of the class body (before properties and methods is conventional).
- Do NOT modify `ToolPluginBase::getRegistrations()` (the `$this->getPluginId() . ':' . $tool['id']` composite name in lines 112-122) — plan 38 deletes this code path entirely. Touching it here is wasted work and out of scope.
- Do NOT modify `ToolPluginManager::getAllTools()`, `parseToolId()`, or `getTool()` (also slated for removal in plan 38).

## Input Dependencies

- Task 2: `DotDerivativeSeparatorTrait` must exist before managers can `use` it.

## Output Artifacts

- Modified files for Tasks 4 (test) and 5 (documentation) to validate against and reference.

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Per-manager edit pattern

For each `*Manager.php` file:

1. Add the `use Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait;` import statement (alphabetically ordered with the other `use` lines).
2. Add `use DotDerivativeSeparatorTrait;` as the first statement inside the class body.

Example for `src/Plugin/ToolPluginManager.php`:

```php
namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class ToolPluginManager extends DefaultPluginManager {

  use DotDerivativeSeparatorTrait;

  // …existing constructor and methods unchanged…
}
```

Note: Drupal's coding standard does not require importing classes from the same namespace, so a `use` for `DotDerivativeSeparatorTrait` is technically redundant inside `Drupal\mcp_server\Plugin`. Including it explicitly is fine and improves readability; either approach passes phpcs. Pick one and apply consistently.

### Per-base-class edit pattern

For each `*Base.php` file, add the constant declaration near the top of the class body:

```php
abstract class ToolPluginBase extends PluginBase implements ToolPluginInterface, ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * The MCP-compatible derivative separator.
   *
   * Overrides PluginBase::DERIVATIVE_SEPARATOR so getBaseId() and
   * getDerivativeId() recognize derivative IDs encoded with `.` by
   * DotDerivativeDiscoveryDecorator.
   */
  public const DERIVATIVE_SEPARATOR = '.';

  // …existing properties and methods unchanged…
}
```

Apply the same pattern to all five base classes. The doc comment can be shorter on the other four; the verbose example above is fine for one and one-liners suffice for the rest, e.g.:

```php
public const DERIVATIVE_SEPARATOR = '.';
```

### Files to modify

Managers (5 files — add trait):
- `src/Plugin/ToolPluginManager.php`
- `src/Plugin/ResourceProviderManager.php`
- `src/Plugin/ResourceTemplateProviderManager.php`
- `src/Plugin/NotificationProviderManager.php`
- `src/Plugin/PromptArgumentCompletionProviderManager.php`

Base classes (5 files — add constant):
- `src/Plugin/ToolPluginBase.php`
- `src/Plugin/ResourceProviderBase.php`
- `src/Plugin/ResourceTemplateProviderBase.php`
- `src/Plugin/NotificationProviderBase.php`
- `src/Plugin/PromptArgumentCompletionProviderBase.php`

### Validation

```
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/src/Plugin/
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/Plugin/
```

Quick grep to confirm coverage:

```
cd /var/www/html/web/modules/contrib/mcp_server && \
  grep -l "DotDerivativeSeparatorTrait" src/Plugin/*Manager.php | wc -l   # expect 5
cd /var/www/html/web/modules/contrib/mcp_server && \
  grep -l "DERIVATIVE_SEPARATOR = '\\.'" src/Plugin/*Base.php | wc -l     # expect 5
```

</details>
