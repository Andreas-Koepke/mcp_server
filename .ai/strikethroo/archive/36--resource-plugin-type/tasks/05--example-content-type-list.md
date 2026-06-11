---
id: 5
group: "example"
dependencies: [1, 2, 3]
status: "completed"
created: "2026-04-19"
skills:
  - drupal-backend
  - php
---

# Reference Implementation: ContentTypeListResource Example

## Objective

Ship a first concrete `ResourceProvider` plugin in `mcp_server_examples` that exposes `drupal://content-types` listing the site's node bundles, plus install config that enables it by default and schema for its per-plugin configuration.

## Skills Required

- `drupal-backend` — Node type entity API, config install and schema, access control.
- `php` — Plugin implementation with dependency injection.

## Acceptance Criteria

- [ ] `modules/mcp_server_examples/src/Plugin/ResourceProvider/ContentTypeListResource.php` exists, extends `ResourceProviderBase`, and uses the `#[ResourceProvider]` attribute with `id: 'content_type_list'`, a translated label, description, and `module_dependencies: ['node']`.
- [ ] `getResources()` returns exactly one entry: `uri: 'drupal://content-types'`, `name: 'Content Type List'`, `description` (filled), `mimeType: 'application/json'`.
- [ ] `getResourceContent('drupal://content-types')` returns `['uri' => 'drupal://content-types', 'mimeType' => 'application/json', 'text' => <json>]` where the JSON body is an array of `{id, label, description}` for each node type the `currentUser` can view (filtering by `access content` on the bundle). Returns `NULL` for any other URI.
- [ ] `checkAccess(string $uri, AccountInterface $account): AccessResultInterface` returns `AccessResult::allowedIfHasPermission($account, 'access content')->addCacheTags(['node_type_list'])->addCacheContexts(['user'])` for the known URI, `AccessResult::forbidden()` for unknown URIs.
- [ ] `modules/mcp_server_examples/config/install/mcp_server.resource_providers.yml` exists and seeds the `content_type_list` plugin as `enabled: true`.
- [ ] `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml` has a new `mcp_server.resource_provider.content_type_list` mapping (fields: `enabled: boolean` only; no plugin-specific options).
- [ ] `modules/mcp_server_examples/README.md` mentions the new "Resource Providers → ContentTypeListResource" section in a style matching the existing "Resource Templates" section.
- [ ] `phpcs` and `phpstan` pass on all new/changed files.
- [ ] After `drush en mcp_server_examples -y` + `drush cache:rebuild`, `drush config:get mcp_server.resource_providers plugins` shows the `content_type_list` entry enabled.

## Technical Requirements

- Plugin class must use constructor dependency injection via `ContainerFactoryPluginInterface` (inherited from `ResourceProviderBase`) and add the `EntityTypeManagerInterface` (already on `ResourceProviderBase`) to load `NodeType` entities.
- JSON output uses `json_encode(..., JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)` and sorts bundles by `id` for deterministic output.
- Bundle visibility filter: skip bundles the account cannot view. For simplicity, filter via `AccessResult::allowedIfHasPermission($account, 'access content')` globally, then iterate — do not attempt per-bundle view permission (node grants are per-node, not per-bundle); the `access content` permission is the correct gate for bundle *listing*.

## Input Dependencies

- Task 01 (contract + manager), Task 02 (schema for `mcp_server.resource_providers`), Task 03 (factory registration path so the example is reachable end-to-end).

## Output Artifacts

- `modules/mcp_server_examples/src/Plugin/ResourceProvider/ContentTypeListResource.php`
- `modules/mcp_server_examples/config/install/mcp_server.resource_providers.yml`
- Updated `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`
- Updated `modules/mcp_server_examples/README.md`

## Implementation Notes

<details>

**Plugin class skeleton:**

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server_examples\Plugin\ResourceProvider;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Attribute\ResourceProvider;
use Drupal\mcp_server\Plugin\ResourceProviderBase;
use Drupal\node\Entity\NodeType;

#[ResourceProvider(
  id: 'content_type_list',
  label: new \Drupal\Core\StringTranslation\TranslatableMarkup('Content Type List'),
  description: new \Drupal\Core\StringTranslation\TranslatableMarkup('Exposes the list of node content types defined on the site as a single MCP resource.'),
  module_dependencies: ['node'],
)]
final class ContentTypeListResource extends ResourceProviderBase {

  private const URI = 'drupal://content-types';

  public function getResources(): array {
    return [[
      'uri' => self::URI,
      'name' => 'Content Type List',
      'description' => 'List of node content types available on this site.',
      'mimeType' => 'application/json',
    ]];
  }

  public function getResourceContent(string $uri): ?array {
    if ($uri !== self::URI) {
      return NULL;
    }

    $storage = $this->entityTypeManager->getStorage('node_type');
    $bundles = array_map(
      static fn(NodeType $type): array => [
        'id' => $type->id(),
        'label' => (string) $type->label(),
        'description' => $type->getDescription() ?: '',
      ],
      array_values($storage->loadMultiple()),
    );
    usort($bundles, static fn(array $a, array $b) => strcmp($a['id'], $b['id']));

    return [
      'uri' => self::URI,
      'mimeType' => 'application/json',
      'text' => json_encode($bundles, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
    ];
  }

  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    if ($uri !== self::URI) {
      return AccessResult::forbidden();
    }
    return AccessResult::allowedIfHasPermission($account, 'access content')
      ->addCacheTags(['node_type_list'])
      ->addCacheContexts(['user']);
  }

}
```

**Install config** `modules/mcp_server_examples/config/install/mcp_server.resource_providers.yml`:
```yaml
plugins:
  - id: content_type_list
    enabled: true
    configuration:
      enabled: true
```

**Schema** — append to `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`:
```yaml
mcp_server.resource_provider.content_type_list:
  type: mapping
  label: 'Content Type List Resource Provider Configuration'
  mapping:
    enabled:
      type: boolean
      label: 'Enabled'
```

**README update** — insert a new section **after** the "Resource Templates" section and **before** the "Prompt Argument Completion Providers" section:

```markdown
### Resource Providers

- **ContentTypeListResource** (`content_type_list`): Exposes a single concrete
  MCP resource at `drupal://content-types` returning a JSON list of
  `{id, label, description}` for every node content type the current user can
  view. Requires the `access content` permission.

The `content_type_list` resource provider is enabled automatically on module
install via `config/install/mcp_server.resource_providers.yml`.
```

**Verification:**
```bash
cd /var/www/html && vendor/bin/drush en mcp_server_examples -y
cd /var/www/html && vendor/bin/drush cache:rebuild
cd /var/www/html && vendor/bin/drush config:get mcp_server.resource_providers plugins
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_examples/
```

</details>
