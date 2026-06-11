---
id: 2
group: "discovery-infrastructure"
dependencies: [1]
status: "completed"
created: 2026-04-26
skills:
  - drupal-backend
  - php
---
# Create DotDerivativeSeparatorTrait

## Objective

Create a PHP trait that overrides `DefaultPluginManager::getDiscovery()` to wrap discovery in `DotDerivativeDiscoveryDecorator` instead of `ContainerDerivativeDiscoveryDecorator`. Plugin managers `use` the trait to opt into the dot-separator encoding.

## Skills Required

- `drupal-backend` — knowledge of `DefaultPluginManager::getDiscovery()`, lazy decorator wiring, and trait composition.
- `php` — PHP traits, visibility modifiers compatible with the parent method.

## Acceptance Criteria

- [ ] File exists at `src/Plugin/DotDerivativeSeparatorTrait.php`.
- [ ] Trait `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` declared.
- [ ] Trait declares `protected function getDiscovery()` mirroring `DefaultPluginManager::getDiscovery()` but instantiating `DotDerivativeDiscoveryDecorator` instead of `ContainerDerivativeDiscoveryDecorator`.
- [ ] Trait short doc-comment explains its purpose and the override target.
- [ ] `phpcs --standard=Drupal,DrupalPractice` and `phpstan analyse` are green for the new file.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

- Namespace: `Drupal\mcp_server\Plugin`.
- Discovery construction logic must mirror the body in `web/core/lib/Drupal/Core/Plugin/DefaultPluginManager.php` `getDiscovery()` (lines ~307-321 in the pinned core).
- Use the same conditional cascade for attribute/annotation discovery class selection (`AttributeDiscoveryWithAnnotations`, `AttributeClassDiscovery`, or `AnnotatedClassDiscovery`).
- Required `use` statements:
  - `Drupal\Core\Plugin\Discovery\AnnotatedClassDiscovery`
  - `Drupal\Core\Plugin\Discovery\AttributeClassDiscovery`
  - `Drupal\Core\Plugin\Discovery\AttributeDiscoveryWithAnnotations`
  - `Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator`
- `declare(strict_types=1);` at the top.

## Input Dependencies

- Task 1: `DotDerivativeDiscoveryDecorator` class must exist for the trait to instantiate it.

## Output Artifacts

- `src/Plugin/DotDerivativeSeparatorTrait.php` — used by Task 3 (every `mcp_server` plugin manager `use`s the trait).

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

The reference parent body lives at `web/core/lib/Drupal/Core/Plugin/DefaultPluginManager.php`:

```php
protected function getDiscovery() {
    if (!$this->discovery) {
      if (isset($this->pluginDefinitionAttributeName) && isset($this->pluginDefinitionAnnotationName)) {
        $discovery = new AttributeDiscoveryWithAnnotations($this->subdir, $this->namespaces, $this->pluginDefinitionAttributeName, $this->pluginDefinitionAnnotationName, $this->additionalAnnotationNamespaces);
      }
      elseif (isset($this->pluginDefinitionAttributeName)) {
        $discovery = new AttributeClassDiscovery($this->subdir, $this->namespaces, $this->pluginDefinitionAttributeName);
      }
      else {
        $discovery = new AnnotatedClassDiscovery($this->subdir, $this->namespaces, $this->pluginDefinitionAnnotationName, $this->additionalAnnotationNamespaces);
      }
      $this->discovery = new ContainerDerivativeDiscoveryDecorator($discovery);
    }
    return $this->discovery;
}
```

Mirror exactly, swapping the final decorator class. The `$this->discovery`, `$this->subdir`, `$this->namespaces`, `$this->pluginDefinitionAttributeName`, `$this->pluginDefinitionAnnotationName`, and `$this->additionalAnnotationNamespaces` properties are inherited from `DefaultPluginManager` — the trait references them via `$this->` because each consuming class extends `DefaultPluginManager`.

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Core\Plugin\Discovery\AnnotatedClassDiscovery;
use Drupal\Core\Plugin\Discovery\AttributeClassDiscovery;
use Drupal\Core\Plugin\Discovery\AttributeDiscoveryWithAnnotations;
use Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator;

/**
 * Wraps plugin discovery in DotDerivativeDiscoveryDecorator.
 *
 * Consumers must extend \Drupal\Core\Plugin\DefaultPluginManager. The trait
 * overrides DefaultPluginManager::getDiscovery() so derivative plugin IDs are
 * encoded with `.` instead of `:`, producing valid MCP wire names.
 *
 * @see \Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator
 */
trait DotDerivativeSeparatorTrait {

  /**
   * {@inheritdoc}
   */
  protected function getDiscovery() {
    if (!$this->discovery) {
      if (isset($this->pluginDefinitionAttributeName) && isset($this->pluginDefinitionAnnotationName)) {
        $discovery = new AttributeDiscoveryWithAnnotations($this->subdir, $this->namespaces, $this->pluginDefinitionAttributeName, $this->pluginDefinitionAnnotationName, $this->additionalAnnotationNamespaces);
      }
      elseif (isset($this->pluginDefinitionAttributeName)) {
        $discovery = new AttributeClassDiscovery($this->subdir, $this->namespaces, $this->pluginDefinitionAttributeName);
      }
      else {
        $discovery = new AnnotatedClassDiscovery($this->subdir, $this->namespaces, $this->pluginDefinitionAnnotationName, $this->additionalAnnotationNamespaces);
      }
      $this->discovery = new DotDerivativeDiscoveryDecorator($discovery);
    }
    return $this->discovery;
  }

}
```

Verify lint:

```
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/src/Plugin/DotDerivativeSeparatorTrait.php
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/Plugin/DotDerivativeSeparatorTrait.php
```

</details>
