---
id: 6
group: "bridge-removal"
dependencies: [2, 3, 4, 5]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
complexity_score: 5
complexity_notes: "Large scope: deletes 2 files, refactors 2 core classes, updates 4 config files. All changes are mechanical once dependencies are in place."
---
# Delete Bridge Services, Refactor Factory/Loader, Update Declarations

## Objective
Delete `McpBridgeService` and `McpResourceBridgeService`, refactor `McpServerFactory` and `PromptConfigLoader` to use plugin managers and entity type manager directly, update `mcp_server.services.yml`, and clean up `info.yml`, `composer.json`, and `routing.yml` declarations.

## Skills Required
- drupal-backend: Drupal service container, config entities, plugin managers
- php: Constructor refactoring, dependency injection

## Acceptance Criteria
- [ ] `src/McpBridgeService.php` is deleted
- [ ] `src/McpResourceBridgeService.php` is deleted
- [ ] `mcp_server.services.yml` removes `mcp_server.bridge` and `mcp_server.resource_bridge` entries
- [ ] `McpServerFactory` constructor takes `(ConfigFactoryInterface, LoggerInterface, EventDispatcherInterface, SessionStoreInterface, ToolPluginManager, ResourceTemplateManager, PromptArgumentCompletionProviderManager, NotificationProviderManager, EntityTypeManagerInterface)`
- [ ] `McpServerFactory::create()` iterates `ToolPluginManager::getRegistrations()` for tool registration
- [ ] `McpServerFactory::create()` iterates `ResourceTemplateManager` directly for resources
- [ ] `McpServerFactory::create()` reads `McpPromptConfig` via `EntityTypeManagerInterface`
- [ ] `McpServerFactory::create()` iterates `NotificationProviderManager` (empty in phase 1)
- [ ] `PromptConfigLoader` constructor takes `(EntityTypeManagerInterface, LoggerInterface, PromptArgumentCompletionProviderManager)`
- [ ] `PromptConfigLoader::load()` queries `McpPromptConfig` entities directly via `$storage->loadByProperties(['status' => TRUE])`
- [ ] `mcp_server.services.yml` is fully updated with new service arguments
- [ ] `mcp_server.info.yml` has no module dependencies (empty `dependencies` or key removed)
- [ ] `composer.json` `require` lists only `php` and `mcp/sdk`
- [ ] `mcp_server.routing.yml` route `mcp_server.handle` uses `options._auth: ['cookie']` (removes `oauth2`)
- [ ] `grep -r "McpBridgeService\|McpResourceBridgeService" src/ *.yml` returns zero matches
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes
- [ ] `vendor/bin/phpstan analyse` passes

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- All plugin managers from tasks 2, 3
- `EntityTypeManagerInterface` for reading `McpPromptConfig` and `McpToolConfig`
- `SessionStoreInterface` for session management (stays in core)
- Understand how `McpServerFactory::create()` currently uses the bridges to register tools, resources, and prompts with the SDK builder

## Input Dependencies
- Task 2: ToolRegistration and ToolPluginManager::getRegistrations()
- Task 3: NotificationProviderManager service
- Task 4: ToolApi implements getRegistrations()
- Task 5: CustomCallToolHandler no longer uses bridge

## Output Artifacts
- `src/McpBridgeService.php` (deleted)
- `src/McpResourceBridgeService.php` (deleted)
- `src/McpServerFactory.php` (modified)
- `src/Capability/Loader/PromptConfigLoader.php` (modified)
- `mcp_server.services.yml` (modified)
- `mcp_server.info.yml` (modified)
- `composer.json` (modified)
- `mcp_server.routing.yml` (modified)

Consumed by tasks 7 (subscriber needs services.yml done), 8 (tests), 9 (documentation).

## Implementation Notes

<details>

### Bridge Deletion

Simply delete:
- `src/McpBridgeService.php`
- `src/McpResourceBridgeService.php`

Remove from `mcp_server.services.yml`:
- `mcp_server.bridge` service entry
- `mcp_server.resource_bridge` service entry

### McpServerFactory Refactoring

Current constructor injects bridges. New constructor:
```php
public function __construct(
  private readonly ConfigFactoryInterface $configFactory,
  private readonly LoggerInterface $logger,
  private readonly EventDispatcherInterface $eventDispatcher,
  private readonly SessionStoreInterface $sessionStore,
  private readonly ToolPluginManager $toolManager,
  private readonly ResourceTemplateManager $resourceTemplateManager,
  private readonly PromptArgumentCompletionProviderManager $completionProviderManager,
  private readonly NotificationProviderManager $notificationManager,
  private readonly EntityTypeManagerInterface $entityTypeManager,
)
```

In `create()`:
1. **Tools**: Iterate `$this->toolManager->getRegistrations()` and call `$builder->addTool()` for each `ToolRegistration`. The builder's `addTool()` takes name, description, schema, and a handler callback. The handler callback should be a dummy/noop since `CustomCallToolHandler` intercepts all `CallToolRequest` messages before they reach the SDK's default dispatch.
2. **Resources**: Iterate `$this->resourceTemplateManager->getDefinitions()` and process as the current code does via `McpResourceBridgeService::getEnabledResources()`. Move that logic inline.
3. **Prompts**: Create `PromptConfigLoader` with `$this->entityTypeManager` and register via `$builder->addLoaders(...)` — or however the current code registers prompt loaders.
4. **Notifications**: Iterate `$this->notificationManager->getDefinitions()`. If empty (phase 1), skip.

### PromptConfigLoader Refactoring

Current code calls `$this->bridge->getEnabledPrompts()`. Replace with:
```php
$storage = $this->entityTypeManager->getStorage('mcp_prompt_config');
$configs = $storage->loadByProperties(['status' => TRUE]);
```

Then iterate `$configs` to build `Prompt` objects as the existing code already does.

### services.yml Updates

Update `mcp_server.server.factory` arguments to match the new constructor. Update the handler service arguments (from task 5). Add `plugin.manager.mcp_server.notification` (from task 3). Remove bridge services.

### info.yml Cleanup

Change:
```yaml
dependencies:
  - drupal:jsonapi
  - tool:tool
  - simple_oauth:simple_oauth
  - simple_oauth_21:simple_oauth_21
```
To either empty list or remove the `dependencies` key entirely.

### composer.json Cleanup

Change `require` to only:
```json
{
  "php": "^8.3",
  "mcp/sdk": "^0.1.0"
}
```

Move `drupal/tool`, `drupal/simple_oauth`, `e0ipso/simple_oauth_21` to `require-dev` if PHPStan or tests need them. Otherwise remove entirely. Check if `drupal/jsonapi` was ever in composer.json (it may be a core module not listed).

### routing.yml Cleanup

Change `/_mcp` route options:
```yaml
  options:
    _auth:
      - cookie
    no_cache: TRUE
```

Remove `oauth2` from the auth list.

### Grep Verification

After all changes, run:
```bash
grep -r "McpBridgeService\|McpResourceBridgeService" src/ *.yml
```
Must return zero matches.

</details>
