---
id: 1
group: "examples-tools"
dependencies: []
status: "completed"
created: "2026-04-18"
skills:
  - drupal-backend
  - php
---
# Create MCP-native tool plugins and update module dependencies

## Objective
Create two MCP-native tool plugins (EchoTool and ContentLookupTool) in `mcp_server_examples` and add `drupal:node` to the module's dependencies.

## Skills Required
- drupal-backend: Drupal plugin system with PHP attributes, ContainerFactoryPluginInterface
- php: PHP 8.3+ strict types, constructor property promotion

## Acceptance Criteria
- [ ] `EchoTool.php` exists at `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php` and extends `ToolPluginBase`
- [ ] `ContentLookupTool.php` exists at `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php` and extends `ToolPluginBase`
- [ ] Both tools override `isEnabled()` to return `TRUE`
- [ ] `mcp_server_examples.info.yml` includes `drupal:node` in dependencies
- [ ] Code passes `phpcs --standard=Drupal,DrupalPractice` and `phpstan analyse`

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- PHP 8.3+ strict types
- Extend `Drupal\mcp_server\Plugin\ToolPluginBase`
- Use `Drupal\mcp_server\Attribute\Tool` PHP attribute for plugin discovery
- Plugin namespace: `Drupal\mcp_server_examples\Plugin\Tool`
- Must implement abstract methods: `getTools()` and `executeTool()`

## Input Dependencies
None - this is a Phase 1 task.

## Output Artifacts
- `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php`
- `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php`
- Updated `modules/mcp_server_examples/mcp_server_examples.info.yml`

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### EchoTool

**File**: `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server_examples\Plugin\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Mcp\Server\ClientGateway;
```

**Attribute**:
```php
#[Tool(
  id: 'echo',
  label: new TranslatableMarkup('Echo'),
  description: new TranslatableMarkup('Echoes back the input message, optionally with a prefix.'),
)]
```

**Key methods**:
- `defaultConfiguration()`: Return `['enabled' => TRUE]` to override the base class default of `FALSE`.
- `getTools()`: Return a single tool definition:
  ```php
  return [
    [
      'id' => 'echo',
      'name' => 'echo',
      'description' => 'Echoes back the provided message.',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'message' => [
            'type' => 'string',
            'description' => 'The message to echo back.',
          ],
          'prefix' => [
            'type' => 'string',
            'description' => 'Optional prefix to prepend to the message.',
          ],
        ],
        'required' => ['message'],
      ],
      'readOnly' => TRUE,
      'destructive' => FALSE,
      'idempotent' => TRUE,
      'openWorld' => FALSE,
    ],
  ];
  ```
- `executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array`:
  - Extract `$message` and `$prefix` from `$arguments`
  - If prefix is set, prepend it: `"$prefix: $message"`
  - Return `['success' => TRUE, 'message' => $result, 'data' => ['echo' => $result]]`

### ContentLookupTool

**File**: `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server_examples\Plugin\Tool;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Mcp\Server\ClientGateway;
use Symfony\Component\DependencyInjection\ContainerInterface;
```

**Attribute**:
```php
#[Tool(
  id: 'content_lookup',
  label: new TranslatableMarkup('Content Lookup'),
  description: new TranslatableMarkup('Looks up a Drupal node by ID and returns its title and body.'),
  module_dependencies: ['node'],
)]
```

**Constructor**: Override `create()` to inject `EntityTypeManagerInterface`:
```php
public function __construct(
  array $configuration,
  string $plugin_id,
  mixed $plugin_definition,
  AccountProxyInterface $currentUser,
  private readonly EntityTypeManagerInterface $entityTypeManager,
) {
  parent::__construct($configuration, $plugin_id, $plugin_definition, $currentUser);
}

public static function create(
  ContainerInterface $container,
  array $configuration,
  $plugin_id,
  $plugin_definition,
): static {
  return new static(
    $configuration,
    $plugin_id,
    $plugin_definition,
    $container->get('current_user'),
    $container->get('entity_type.manager'),
  );
}
```

**Key methods**:
- `defaultConfiguration()`: Return `['enabled' => TRUE]`.
- `checkAccess(AccountInterface $account)`: Return `AccessResult::allowedIfHasPermission($account, 'access content')`.
- `getTools()`: Return single tool with `node_id` (integer, required) input.
  ```php
  'inputSchema' => [
    'type' => 'object',
    'properties' => [
      'node_id' => [
        'type' => 'integer',
        'description' => 'The node ID to look up.',
      ],
    ],
    'required' => ['node_id'],
  ],
  ```
- `executeTool()`:
  - Load node: `$this->entityTypeManager->getStorage('node')->load($arguments['node_id'])`
  - If not found: return `['success' => FALSE, 'message' => 'Node not found.', 'data' => []]`
  - Check entity access: `$node->access('view', $this->currentUser)` — if denied, return failure
  - Extract title and body text: `$node->get('body')->value ?? ''`
  - Return success with `['title' => ..., 'body' => ...]`

### Module info.yml update

Add `drupal:node` to `modules/mcp_server_examples/mcp_server_examples.info.yml`:
```yaml
dependencies:
  - mcp_server:mcp_server
  - drupal:jsonapi
  - drupal:node
```

</details>
