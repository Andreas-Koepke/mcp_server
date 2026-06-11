---
id: 5
group: "bridge-removal"
dependencies: [1, 2]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Refactor CustomCallToolHandler with Event Dispatch

## Objective
Rewrite `CustomCallToolHandler` to resolve tool plugins via `ToolPluginManager`, dispatch `McpAuthorizeCallEvent` before execution, and remove all `McpBridgeService` references.

## Skills Required
- drupal-backend: Symfony event dispatcher, Drupal service injection
- php: MCP SDK handler interface, error handling patterns

## Acceptance Criteria
- [ ] `CustomCallToolHandler` constructor takes `(ToolPluginManager, EventDispatcherInterface, LoggerInterface, AccountProxyInterface, RequestStack)`
- [ ] `handle()` dispatches `McpAuthorizeCallEvent` as the FIRST action after request validation (before any other service calls)
- [ ] If `isDenied()`, handler throws `McpAuthorizationDeniedException` with the event's HTTP status and reason
- [ ] Handler resolves the plugin via `ToolPluginManager::getRegistrations()`, matches by `mcpName`
- [ ] Handler calls `$plugin->executeTool($registration, $toolId, $args, $gateway)` with the matched `ToolRegistration`
- [ ] No references to `McpBridgeService` remain in the file
- [ ] No references to `AuthenticationRequiredException` or `InsufficientScopeException` remain (those were bridge-era exceptions; the event subscriber now handles auth)
- [ ] Error responses use `McpAuthorizationDeniedException` for auth failures
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes
- [ ] `vendor/bin/phpstan analyse` passes

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `Drupal\mcp_server\Plugin\ToolPluginManager` for tool resolution
- `Symfony\Component\EventDispatcher\EventDispatcherInterface`
- `Drupal\Core\Session\AccountProxyInterface` for current user
- `Symfony\Component\HttpFoundation\RequestStack` for the HTTP request
- `Drupal\mcp_server\Event\McpAuthorizeCallEvent` (from task 1)
- `Drupal\mcp_server\Event\McpOperationDescriptor` (from task 1)
- `Drupal\mcp_server\Exception\McpAuthorizationDeniedException` (from task 1)
- `Drupal\mcp_server\Plugin\ToolRegistration` (from task 2)

## Input Dependencies
- Task 1: Authorization event system (McpAuthorizeCallEvent, McpOperationDescriptor, McpAuthorizationDeniedException)
- Task 2: ToolRegistration DTO and ToolPluginManager::getRegistrations()

## Output Artifacts
- `src/Handler/CustomCallToolHandler.php` (modified)

Consumed by task 6 (services.yml update for handler arguments) and task 8 (new kernel test).

## Implementation Notes

<details>

### Handler Refactoring

The current `CustomCallToolHandler::handle()` flow:
1. Extract tool name + arguments from `CallToolRequest`
2. Call `$this->bridge->executeMcpTool($name, $args, $gateway)`
3. Catch `AuthenticationRequiredException` / `InsufficientScopeException` → return error markers
4. Format result into `CallToolResult`

The new flow:
1. Extract tool name + arguments from `CallToolRequest`
2. Find matching `ToolRegistration` from `ToolPluginManager::getRegistrations()` by `mcpName`
3. If not found, return an error response (tool not found)
4. Build `McpOperationDescriptor` with type=`McpAuthorizeCallEvent::OPERATION_TYPE_TOOL`, name=the MCP name, pluginId from registration, configEntity from registration
5. Build `McpAuthorizeCallEvent` with the descriptor, `$this->currentUser`, and the PSR-7 request (convert from `$this->requestStack->getCurrentRequest()` if needed, or pass NULL for STDIO)
6. Dispatch the event via `$this->dispatcher->dispatch($event, McpAuthorizeCallEvent::EVENT_NAME)`
7. If `$event->isDenied()`, throw `new McpAuthorizationDeniedException($event->getReason(), $event->getHttpStatus())`
8. Instantiate the plugin via `$this->toolManager->createInstance($registration->pluginId)`
9. Call `$plugin->executeTool($registration, $toolId, $args, $gateway)`
10. Format result (preserve existing result formatting logic)

### Error Handling

The `McpAuthorizationDeniedException` should be caught in the `handle()` method itself (or let it propagate to the controller). Check how `McpServerController` currently handles the `[AUTH_REQUIRED]` and `[INSUFFICIENT_SCOPE]` markers and update accordingly. The controller should catch `McpAuthorizationDeniedException` and translate to:
- HTTP 401/403 response for HTTP transport
- JSON-RPC error for the protocol

**Important**: Also update `McpServerController` if it currently inspects error markers from the old bridge exceptions. The controller should now catch `McpAuthorizationDeniedException` instead.

### PSR-7 Request

The event takes `?ServerRequestInterface`. In HTTP context, the Symfony request is available via `RequestStack`. You may need to convert it using `symfony/psr-http-message-bridge` or simply pass the Symfony request if the subscriber doesn't need PSR-7. Check what `OAuthScopeValidator` expects. If it works with Symfony's `Request`, adjust the event's type accordingly (use `?Request` from Symfony instead of PSR-7), OR keep PSR-7 and convert in the handler.

### Service Definition Update

The `mcp_server.services.yml` entry for the handler service needs updating. If the handler is registered as a tagged service or directly referenced, update its arguments. This YAML change will be finalized in task 6 but should be noted here.

</details>
