---
id: 3
group: "notification-stub"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create Notification Plugin Type Stub

## Objective
Create the notification plugin type (attribute, interface, base class, manager) to claim the API surface for future notification providers. No concrete plugins are shipped; the contract is established.

## Skills Required
- drupal-backend: Drupal plugin system with attribute-based discovery, DefaultPluginManager subclasses

## Acceptance Criteria
- [ ] `src/Attribute/Notification.php` exists as a PHP 8 attribute class
- [ ] `src/Plugin/NotificationProviderInterface.php` exists extending `PluginInspectionInterface`
- [ ] `src/Plugin/NotificationProviderBase.php` exists extending `PluginBase`
- [ ] `src/Plugin/NotificationProviderManager.php` exists extending `DefaultPluginManager`
- [ ] Manager uses `Notification` attribute, plugin subdirectory `Plugin/Notification`
- [ ] Manager registered as `plugin.manager.mcp_server.notification` in `mcp_server.services.yml`
- [ ] No `src/Plugin/Notification/` directory exists (no concrete plugins)
- [ ] `NotificationProviderBase::getNotifications()` returns an empty array by default
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes for new files

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `Drupal\Component\Plugin\PluginInspectionInterface`
- `Drupal\Core\Plugin\PluginBase`
- `Drupal\Core\Plugin\DefaultPluginManager`
- Mirror the pattern used by `src/Attribute/Tool.php` and `ToolPluginManager`

## Input Dependencies
None — this is a standalone task.

## Output Artifacts
- `src/Attribute/Notification.php` (new)
- `src/Plugin/NotificationProviderInterface.php` (new)
- `src/Plugin/NotificationProviderBase.php` (new)
- `src/Plugin/NotificationProviderManager.php` (new)
- `mcp_server.services.yml` (modified — add service entry)

Consumed by task 6 (McpServerFactory refactor injects the manager).

## Implementation Notes

<details>

### Notification Attribute (`src/Attribute/Notification.php`)

Mirror `src/Attribute/Tool.php` structure:
```php
declare(strict_types=1);

namespace Drupal\mcp_server\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;
```

- `#[\Attribute(\Attribute::TARGET_CLASS)]`
- `final class Notification extends Plugin`
- Constructor: `string $id`, `TranslatableMarkup $label`, `?TranslatableMarkup $description = NULL`
- Read the existing `Tool.php` attribute to match exactly the same pattern (it likely extends `Plugin` or `AttributeBase`).

### NotificationProviderInterface (`src/Plugin/NotificationProviderInterface.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginInspectionInterface;
```

- `interface NotificationProviderInterface extends PluginInspectionInterface`
- Declares: `public function getNotifications(): iterable;`
- PHPDoc: "Returns notifications provided by this plugin. Phase 1 ships the contract only; no providers exist."

### NotificationProviderBase (`src/Plugin/NotificationProviderBase.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Plugin\PluginBase;
```

- `abstract class NotificationProviderBase extends PluginBase implements NotificationProviderInterface`
- Default `getNotifications()` returns `[]`

### NotificationProviderManager (`src/Plugin/NotificationProviderManager.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\mcp_server\Attribute\Notification;
```

- `final class NotificationProviderManager extends DefaultPluginManager`
- Constructor calls parent with:
  - subdir: `Plugin/Notification`
  - attribute: `Notification::class`
  - interface: `NotificationProviderInterface::class`
- Mirror the `ToolPluginManager` constructor pattern for cache and module handler.

### Service Registration

Add to `mcp_server.services.yml`:
```yaml
  plugin.manager.mcp_server.notification:
    class: Drupal\mcp_server\Plugin\NotificationProviderManager
    parent: default_plugin_manager
```

</details>
