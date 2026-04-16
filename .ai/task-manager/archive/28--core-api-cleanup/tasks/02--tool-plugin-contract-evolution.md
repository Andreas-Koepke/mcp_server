---
id: 2
group: "tool-contract"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Evolve Tool Plugin Contract with ToolRegistration and getRegistrations()

## Objective
Introduce `ToolRegistration` DTO and add `getRegistrations()` to `ToolPluginInterface`, `ToolPluginBase`, and `ToolPluginManager` so that one plugin can publish multiple MCP tools without a central bridge aggregator.

## Skills Required
- drupal-backend: Drupal plugin system, `DefaultPluginManager` extensions
- php: DTOs, iterables, PHP 8.3 patterns

## Acceptance Criteria
- [ ] `src/Plugin/ToolRegistration.php` exists as a `final readonly` DTO with `mcpName`, `description`, `inputSchema`, `configEntity`, `pluginId`
- [ ] `ToolPluginInterface` declares `public function getRegistrations(): iterable`
- [ ] `ToolPluginBase` provides a default `getRegistrations()` yielding one registration from attribute metadata
- [ ] `ToolPluginManager` gains `public function getRegistrations(): iterable` that aggregates across all plugins, deduplicates by `mcpName` (first-wins), and logs a warning on collision
- [ ] `ToolPluginInterface::executeTool()` signature gains `?ToolRegistration $registration = NULL` as first parameter so multi-tool plugins can route calls
- [ ] Existing single-tool plugins continue to work without overriding `getRegistrations()`
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes for modified files
- [ ] `vendor/bin/phpstan analyse` passes for modified files

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `Drupal\Core\Config\Entity\ConfigEntityInterface` for the optional config entity
- `Drupal\Core\Plugin\DefaultPluginManager` for the manager
- `Psr\Log\LoggerInterface` for collision warnings in the manager
- The manager's `getRegistrations()` must instantiate each plugin via `createInstance()` and yield from each plugin's `getRegistrations()`

## Input Dependencies
None — this is a foundational task with no prerequisites.

## Output Artifacts
- `src/Plugin/ToolRegistration.php` (new)
- `src/Plugin/ToolPluginInterface.php` (modified)
- `src/Plugin/ToolPluginBase.php` (modified)
- `src/Plugin/ToolPluginManager.php` (modified)

These are consumed by tasks 4 (ToolApi refactor), 5 (CustomCallToolHandler refactor), and 6 (factory refactor).

## Implementation Notes

<details>

### ToolRegistration DTO (`src/Plugin/ToolRegistration.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Config\Entity\ConfigEntityInterface;
```

- `final readonly class ToolRegistration`
- Constructor with public promotion: `string $mcpName`, `string $description`, `array $inputSchema`, `string $pluginId`, `?ConfigEntityInterface $configEntity = NULL`
- No methods — pure data carrier.

### ToolPluginInterface changes

Add to the interface:
```php
/**
 * Returns MCP tool registrations provided by this plugin.
 *
 * Single-tool plugins yield one registration derived from their attribute.
 * Multi-tool plugins (e.g. ToolApi) yield one per configured tool.
 *
 * @return iterable<\Drupal\mcp_server\Plugin\ToolRegistration>
 */
public function getRegistrations(): iterable;
```

Update `executeTool()` signature — add `?ToolRegistration $registration = NULL` as the first parameter:
```php
public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array;
```

This allows multi-tool plugins to use the registration to route the call. Existing single-tool plugins can ignore it.

### ToolPluginBase changes

Add default `getRegistrations()` implementation:
```php
public function getRegistrations(): iterable {
  $tools = $this->getTools();
  foreach ($tools as $tool) {
    yield new ToolRegistration(
      mcpName: $this->getPluginId() . ':' . $tool['id'],
      description: $tool['description'] ?? '',
      inputSchema: $tool['inputSchema'] ?? [],
      pluginId: $this->getPluginId(),
    );
  }
}
```

Note: The default creates mcpName from `pluginId:toolId` using the existing `getTools()` method. This preserves the current naming convention from `ToolPluginManager::getAllTools()` which uses `full_id` = `plugin_id:tool_id`.

### ToolPluginManager changes

Add to the manager class:
```php
/**
 * Gets all tool registrations from all enabled plugins.
 *
 * Deduplicates by MCP name (first-wins). Logs a warning on collision.
 *
 * @return iterable<\Drupal\mcp_server\Plugin\ToolRegistration>
 */
public function getRegistrations(): iterable {
  $seen = [];
  foreach ($this->getDefinitions() as $plugin_id => $definition) {
    try {
      $plugin = $this->createInstance($plugin_id);
      if (!$plugin->isEnabled()) {
        continue;
      }
      foreach ($plugin->getRegistrations() as $registration) {
        if (isset($seen[$registration->mcpName])) {
          $this->logger->warning('Duplicate MCP tool name "@name" from plugin "@plugin"; ignoring in favor of "@first".', [
            '@name' => $registration->mcpName,
            '@plugin' => $plugin_id,
            '@first' => $seen[$registration->mcpName],
          ]);
          continue;
        }
        $seen[$registration->mcpName] = $plugin_id;
        yield $registration;
      }
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to get registrations from plugin "@plugin": @message', [
        '@plugin' => $plugin_id,
        '@message' => $e->getMessage(),
      ]);
    }
  }
}
```

The manager needs a `LoggerInterface` injected. Check if it already has one; if not, add it via the constructor or use `\Drupal::logger()` — but prefer constructor injection. The manager is already a service in `mcp_server.services.yml`, so add the logger argument there.

Important: The manager's existing `getAllTools()` and `getTool()` methods should remain for now (they may be used elsewhere). They can be deprecated in a later cleanup.

</details>
