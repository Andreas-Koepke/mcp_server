---
id: 1
group: "discovery-infrastructure"
dependencies: []
status: "completed"
created: 2026-04-26
skills:
  - drupal-backend
  - php
---
# Create DotDerivativeDiscoveryDecorator

## Objective

Create a subclass of `ContainerDerivativeDiscoveryDecorator` that overrides `encodePluginId()` and `decodePluginId()` to use `.` instead of the hardcoded `:` literal so derivative plugin IDs are valid MCP wire names.

## Skills Required

- `drupal-backend` — knowledge of Drupal's plugin discovery decorator pattern.
- `php` — PHP 8.3+ class definition with `declare(strict_types=1)`.

## Acceptance Criteria

- [ ] File exists at `src/Plugin/Discovery/DotDerivativeDiscoveryDecorator.php`.
- [ ] Class `Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator` extends `Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator`.
- [ ] `encodePluginId(string $base_plugin_id, string $derivative_id)` returns `"$base_plugin_id.$derivative_id"` when `$derivative_id` is non-empty, otherwise `$base_plugin_id`.
- [ ] `decodePluginId(string $plugin_id)` splits on the first `.` and returns `[base, derivative]`, or `[plugin_id, '']` if no `.` is present.
- [ ] Class doc comment names the parent class and lists the two overridden methods.
- [ ] `phpcs --standard=Drupal,DrupalPractice` and `phpstan analyse` are green for the new file.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Namespace: `Drupal\mcp_server\Plugin\Discovery`.
- Parent class: `Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator` (NOT the bare component decorator — container injection for derivers like `McpToolConfigDeriver` must be preserved).
- Method signatures must match the parent (`protected function encodePluginId($base_plugin_id, $derivative_id)` and `protected function decodePluginId($plugin_id)` — types per parent in the pinned Drupal 11.x version).
- `declare(strict_types=1);` at the top.
- No state, no constructor, no other methods.

## Input Dependencies

None.

## Output Artifacts

- `src/Plugin/Discovery/DotDerivativeDiscoveryDecorator.php` — used by Task 2 (the trait wires this class into the plugin managers).

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

The reference parent body lives at `web/core/lib/Drupal/Component/Plugin/Discovery/DerivativeDiscoveryDecorator.php` lines 132-162. The parent uses `strpos($plugin_id, ':')` to detect the separator and `explode(':', $plugin_id, 2)` to split. Your override mirrors this logic with `.`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin\Discovery;

use Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator;

/**
 * Encodes derivative plugin IDs using `.` instead of `:`.
 *
 * Drupal core's DerivativeDiscoveryDecorator hardcodes `:` in
 * encodePluginId() and decodePluginId(). The MCP spec's NameValidator rejects
 * `:` in tool/prompt/resource names. Subclassing the container-aware decorator
 * preserves dependency injection for derivers while changing the wire-name
 * separator to a character the MCP NameValidator accepts.
 *
 * @see \Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator
 * @see \Drupal\Component\Plugin\Discovery\DerivativeDiscoveryDecorator::encodePluginId()
 * @see \Drupal\Component\Plugin\Discovery\DerivativeDiscoveryDecorator::decodePluginId()
 */
final class DotDerivativeDiscoveryDecorator extends ContainerDerivativeDiscoveryDecorator {

  /**
   * {@inheritdoc}
   */
  protected function encodePluginId($base_plugin_id, $derivative_id) {
    if ($derivative_id) {
      return "$base_plugin_id.$derivative_id";
    }
    return $base_plugin_id;
  }

  /**
   * {@inheritdoc}
   */
  protected function decodePluginId($plugin_id) {
    if (strpos($plugin_id, '.')) {
      return explode('.', $plugin_id, 2);
    }
    return [$plugin_id, ''];
  }

}
```

Run lint and static analysis from the repo root:

```
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/src/Plugin/Discovery/
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/Plugin/Discovery/
```

</details>
