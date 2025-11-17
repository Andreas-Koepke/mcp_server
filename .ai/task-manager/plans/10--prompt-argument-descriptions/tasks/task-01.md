---
id: 1
group: "custom-handler"
dependencies: []
status: "completed"
created: 2025-01-17
skills:
  - php
  - mcp-sdk
---
# Create Custom GetPromptRequestHandler

## Objective
Implement a custom request handler that intercepts `prompts/get` requests and constructs `PromptArgument` objects directly from configuration, bypassing SDK's reflection-based argument discovery to properly expose argument descriptions and titles.

## Skills Required
- PHP 8.3+ with MCP SDK request handler implementation
- Understanding of MCP protocol response format

## Acceptance Criteria
- [ ] `GetPromptRequestHandler` class created at `src/Handler/Request/GetPromptRequestHandler.php`
- [ ] Handler implements `RequestHandlerInterface<GetPromptResult>`
- [ ] Handler intercepts `prompts/get` requests
- [ ] Loads prompt configuration from `McpBridgeService`
- [ ] Constructs `PromptArgument` objects with descriptions from configuration
- [ ] Returns proper `GetPromptResult` with all metadata (title, description, arguments)
- [ ] Handler registered in `McpServerFactory` before SDK's default handler

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

<details>
<summary>Detailed Implementation Specifications</summary>

### Handler Class Structure
Create `src/Handler/Request/GetPromptRequestHandler.php`:
```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Handler\Request;

use Drupal\mcp_server\McpBridgeService;
use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\Request;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\PromptArgument;
use Mcp\Schema\Request\GetPromptRequest;
use Mcp\Schema\Result\GetPromptResult;
use Mcp\Server\Handler\Request\RequestHandlerInterface;
use Mcp\Server\Session\SessionInterface;
use Psr\Log\LoggerInterface;

final class GetPromptRequestHandler implements RequestHandlerInterface {

  public function __construct(
    private readonly McpBridgeService $mcpBridge,
    private readonly LoggerInterface $logger,
  ) {}

  public function supports(Request $request): bool {
    return $request instanceof GetPromptRequest;
  }

  public function handle(Request $request, SessionInterface $session): Response|Error {
    // Implementation
  }
}
```

### Handler Implementation Logic
1. **Check request type**: Verify request is `GetPromptRequest`
2. **Load configuration**: Get prompt data from `McpBridgeService::getMcpPrompt()`
3. **Build PromptArgument objects**:
   ```php
   $arguments = [];
   foreach ($prompt_data['arguments'] ?? [] as $arg) {
       $arguments[] = new PromptArgument(
           name: $arg['name'],
           description: $arg['description'] ?? null,
           required: $arg['required'] ?? false,
       );
   }
   ```
4. **Get messages**: Call handler to get messages array
5. **Return GetPromptResult**: Package everything into proper response

### Error Handling
- Return `Error::forResourceNotFound()` if prompt not found
- Return `Error::forInternalError()` for unexpected exceptions
- Log all errors appropriately

### Registration
Add to `McpServerFactory::create()` BEFORE SDK's default handler:
```php
$customGetPromptHandler = new GetPromptRequestHandler(
    $this->mcpBridge,
    $this->logger
);
$builder->addRequestHandler($customGetPromptHandler);
```

</details>

## Input Dependencies
- Existing `McpBridgeService::getMcpPrompt()` method
- MCP SDK's request handler infrastructure

## Output Artifacts
- `src/Handler/Request/GetPromptRequestHandler.php`

## Implementation Notes
- **Handler Priority**: Custom handlers added via `addRequestHandler()` run BEFORE SDK's built-in handlers, so our handler will intercept first
- **Argument Construction**: Manually create `PromptArgument` objects from config data - no reflection needed
- **Message Handling**: Still use existing handler for message generation, just construct metadata differently
