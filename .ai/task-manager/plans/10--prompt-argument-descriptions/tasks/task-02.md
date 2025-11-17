---
id: 2
group: "simplification"
dependencies: [1]
status: "completed"
created: 2025-01-17
skills:
  - php
  - drupal-services
---
# Remove PromptHandlerFactory and Simplify Prompt Registration

## Objective
Remove the `PromptHandlerFactory` service and simplify prompt registration in `McpServerFactory`, since arguments are now handled by the custom request handler rather than through reflection.

## Skills Required
- PHP service refactoring
- Drupal service container configuration

## Acceptance Criteria
- [ ] `PromptHandlerFactory` service removed from `mcp_server.services.yml`
- [ ] `src/Service/PromptHandlerFactory.php` file deleted
- [ ] `McpServerFactory` constructor no longer injects `PromptHandlerFactory`
- [ ] Prompt registration uses simple message-returning handlers
- [ ] All tests pass after refactoring
- [ ] Cache rebuild completes successfully

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

<details>
<summary>Detailed Implementation Specifications</summary>

### Remove Service Registration
Delete from `mcp_server.services.yml`:
```yaml
  mcp_server.prompt_handler_factory:
    class: Drupal\mcp_server\Service\PromptHandlerFactory
    arguments: ['@mcp_server.bridge']
```

### Update McpServerFactory
Remove `PromptHandlerFactory` from constructor:
```php
// OLD:
public function __construct(
  // ... other params
  private readonly PromptHandlerFactory $promptHandlerFactory,
) {}

// NEW:
public function __construct(
  // ... other params (remove promptHandlerFactory)
) {}
```

Remove from service definition in `mcp_server.services.yml`:
```yaml
  mcp_server.server.factory:
    class: Drupal\mcp_server\McpServerFactory
    arguments:
      - '@config.factory'
      - '@mcp_server.bridge'
      - '@logger.channel.mcp_server'
      - '@event_dispatcher'
      - '@mcp_server.session_store'
      # Remove: - '@mcp_server.prompt_handler_factory'
```

### Simplify Prompt Registration
Replace current logic (lines ~94-107 in `McpServerFactory.php`):
```php
// OLD:
foreach ($enabled_prompts as $prompt_data) {
  $handler = $this->promptHandlerFactory->createHandler(
    $prompt_data['name'],
    $prompt_data['arguments'] ?? []
  );

  $builder->addPrompt(
    handler: $handler,
    name: $prompt_data['name'],
    description: $prompt_data['description'] ?? NULL,
    icons: NULL,
    meta: NULL,
  );
}

// NEW:
foreach ($enabled_prompts as $prompt_data) {
  $builder->addPrompt(
    handler: fn(array $args = []) => $this->mcpBridge->getMcpPrompt($prompt_data['name'])['messages'] ?? [],
    name: $prompt_data['name'],
    description: $prompt_data['description'] ?? NULL,
    icons: NULL,
    meta: NULL,
  );
}
```

### Delete PromptHandlerFactory File
```bash
rm src/Service/PromptHandlerFactory.php
```

</details>

## Input Dependencies
- Completed Task 1: Custom `GetPromptRequestHandler` implementation
- Custom handler now manages argument metadata

## Output Artifacts
- Modified `src/McpServerFactory.php`
- Modified `mcp_server.services.yml`
- Deleted `src/Service/PromptHandlerFactory.php`

## Implementation Notes
- **Why Remove**: `PromptHandlerFactory` was created to generate dynamic closures with typed parameters for reflection. Since custom handler bypasses reflection entirely, factory is no longer needed
- **Simplification**: Returning to simple closure approach makes code cleaner and easier to maintain
- **No Functionality Loss**: All argument metadata now comes from custom handler, not reflection
