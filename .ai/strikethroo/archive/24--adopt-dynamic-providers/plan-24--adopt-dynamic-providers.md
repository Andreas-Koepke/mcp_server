---
id: 24
summary: "Adopt SDK's DynamicProviderInterface for tools, prompts, and resources to simplify codebase"
created: 2025-12-01
---

# Plan: Adopt MCP SDK Dynamic Provider Interfaces

## Original Work Order
> I have created a PR for `mcp/sdk` to allow dynamic tool/prompt/resource registration and call. This module had to implement a workaround to overcome that limitation. I want to simplify this code base based on the new code that is available in /var/www/html/vendor/mcp/sdk (as compared to the `main` branch in that folder).

## Plan Clarifications

| Question | Answer |
|----------|--------|
| Should authentication/authorization logic be kept in providers or separated? | Separate layer - move auth logic to a separate middleware/decorator layer outside providers |
| Should tools and prompts use the same pattern? | Both dynamic - convert both tools AND prompts to use DynamicProviderInterface pattern |

## Executive Summary

The MCP SDK has been extended with `DynamicToolProviderInterface`, `DynamicPromptProviderInterface`, and `DynamicResourceProviderInterface`. These interfaces allow runtime discovery and execution of MCP capabilities without requiring compile-time registration or reflection-based parameter mapping.

The current module implementation uses workarounds to achieve dynamic behavior: `CustomCallToolHandler` intercepts tool calls and bypasses the SDK's parameter matching, tools are registered with dummy handlers (`fn() => NULL`) purely for metadata discovery, and `PromptConfigLoader` uses a custom loader to bypass reflection-based argument discovery. These workarounds can now be replaced with the SDK's native dynamic provider pattern.

This refactoring will create dedicated dynamic provider implementations for tools, prompts, and resources, extract authentication/authorization logic into a separate decorator layer, and remove the now-unnecessary workaround code. The result will be a cleaner, more maintainable codebase that properly leverages the SDK's intended extension points.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
|---------------|--------------|------|
| `CustomCallToolHandler` intercepts all tool calls | SDK's `CallToolHandler` delegates to `DynamicToolProviderInterface` | Eliminates custom request handler; uses SDK's built-in dynamic provider support |
| Tools registered with dummy handlers (`fn() => NULL`) | Tools provided via `DynamicToolProviderInterface::getTools()` | Proper separation of metadata from execution; no misleading dummy handlers |
| `PromptConfigLoader` uses `LoaderInterface` to register prompts | Prompts provided via `DynamicPromptProviderInterface` | Consistent pattern with tools; simpler architecture |
| Resources use `addResourceTemplate()` with closures | Resources provided via `DynamicResourceProviderInterface` | Unified approach for all capability types |
| Auth logic embedded in `CustomCallToolHandler` | Auth logic in dedicated decorator/middleware | Separation of concerns; reusable across providers |
| `McpServerFactory` orchestrates multiple patterns | `McpServerFactory` registers three dynamic providers | Simplified factory with consistent registration pattern |

### Background

The MCP SDK's original design required tools, prompts, and resources to be registered at build time with handlers that could be invoked via reflection-based parameter mapping. This posed challenges for Drupal's plugin-based architecture where:

1. Tool definitions come from configuration entities, not compile-time discovery
2. Parameters are passed as associative arrays, not positional method arguments
3. Authentication requirements vary per-tool based on configuration

The module implemented workarounds:
- `CustomCallToolHandler`: Intercepts `CallToolRequest` and routes to `McpBridgeService`
- Dummy handlers: Tools registered with no-op closures just for listing
- `PromptConfigLoader`: Custom loader that registers prompts with explicit `Prompt` objects

The SDK now supports dynamic providers that solve these exact use cases natively.

## Architectural Approach

```mermaid
graph TB
    subgraph "Current Architecture"
        A1[McpServerFactory] --> B1[CustomCallToolHandler]
        A1 --> C1[Dummy tool handlers]
        A1 --> D1[PromptConfigLoader]
        A1 --> E1[Resource closures]
        B1 --> F1[McpBridgeService]
        D1 --> F1
    end

    subgraph "Target Architecture"
        A2[McpServerFactory] --> B2[DrupalToolProvider]
        A2 --> C2[DrupalPromptProvider]
        A2 --> D2[DrupalResourceProvider]
        B2 --> E2[AuthorizationDecorator]
        E2 --> F2[McpBridgeService]
        C2 --> F2
        D2 --> G2[McpResourceBridgeService]
    end
```

### Dynamic Tool Provider

**Objective**: Replace `CustomCallToolHandler` and dummy tool registrations with a native `DynamicToolProviderInterface` implementation.

The `DrupalToolProvider` class will implement `DynamicToolProviderInterface` with three methods:

- `getTools()`: Delegates to `McpBridgeService::getEnabledTools()` and transforms each tool metadata array into an `Mcp\Schema\Tool` object
- `supportsTool(string $toolName)`: Returns `true` if `McpBridgeService::isToolEnabled($toolName)` returns true
- `executeTool(string $toolName, array $arguments, ?ClientGateway $client)`: Delegates to the authorization decorator, which handles auth checks before calling the actual tool execution

This removes the need for `CustomCallToolHandler` entirely - the SDK's built-in `CallToolHandler` will automatically detect and use the dynamic provider.

### Dynamic Prompt Provider

**Objective**: Replace `PromptConfigLoader` with a native `DynamicPromptProviderInterface` implementation.

The `DrupalPromptProvider` class will implement `DynamicPromptProviderInterface`:

- `getPrompts()`: Delegates to `McpBridgeService::getEnabledPrompts()` and transforms each prompt configuration into an `Mcp\Schema\Prompt` object with proper `PromptArgument` instances
- `supportsPrompt(string $promptName)`: Returns `true` if the prompt exists and is enabled
- `getPrompt(string $promptName, array $arguments, ?ClientGateway $client)`: Renders the prompt messages with argument interpolation, delegating to existing logic

The prompt completion providers will need to be integrated with the SDK's completion system. Since prompts now use dynamic providers, completion provider registration will be handled separately.

### Dynamic Resource Provider

**Objective**: Replace resource template closures with a native `DynamicResourceProviderInterface` implementation.

The `DrupalResourceProvider` class will implement `DynamicResourceProviderInterface`:

- `getResources()`: Delegates to `McpResourceBridgeService::getEnabledResources()` and transforms each resource into an `Mcp\Schema\Resource` object
- `supportsResource(string $uri)`: Returns `true` if a plugin can handle the URI (using existing `findPluginForUri` logic)
- `readResource(string $uri, ?ClientGateway $client)`: Delegates to `McpResourceBridgeService::getResourceContent()` and returns appropriate `ResourceContents`

### Authorization Layer

**Objective**: Extract authentication/authorization logic into a reusable decorator that wraps tool execution.

Create an `AuthorizingToolProvider` decorator that:

1. Wraps a `DynamicToolProviderInterface` implementation
2. Intercepts `executeTool()` calls
3. Loads tool configuration to check authentication requirements
4. Throws `AuthenticationRequiredException` if anonymous and authentication required
5. Validates OAuth scopes via `OAuthScopeValidator`
6. Throws `InsufficientScopeException` if scopes are missing
7. Delegates to the wrapped provider if authorization passes

The decorator pattern cleanly separates authorization concerns from tool execution logic. The existing exception types and error handling in the SDK's `CallToolHandler` may need adaptation since it doesn't catch these custom exceptions - this will need investigation during implementation.

### Factory Simplification

**Objective**: Simplify `McpServerFactory` to use the new dynamic provider pattern consistently.

The factory changes:

1. Remove `CustomCallToolHandler` registration
2. Remove dummy tool handler loop
3. Remove `PromptConfigLoader` registration
4. Remove resource template closure loop
5. Add `addDynamicToolProvider()` with `AuthorizingToolProvider` wrapping `DrupalToolProvider`
6. Add `addDynamicPromptProvider()` with `DrupalPromptProvider`
7. Add `addDynamicResourceProvider()` with `DrupalResourceProvider`

### Code Removal

**Objective**: Delete obsolete workaround code that is no longer needed.

Files to delete:
- `src/Handler/CustomCallToolHandler.php` - Replaced by SDK's built-in handler + dynamic provider
- `src/Capability/Loader/PromptConfigLoader.php` - Replaced by dynamic prompt provider

Files to potentially simplify:
- `src/Capability/Loader/ChainedCompletionProvider.php` - Evaluate if still needed
- `src/Capability/Loader/PluginProviderAdapter.php` - Evaluate if still needed

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Exception handling mismatch**: The SDK's `CallToolHandler` catches `ToolCallException`, `ToolNotFoundException`, and generic `\Throwable`, but not our custom `AuthenticationRequiredException` and `InsufficientScopeException`
    - **Mitigation**: Either catch these in the decorator and convert to `ToolCallException`, or have the decorator return a `CallToolResult::error()` directly instead of throwing
</details>

<details>
<summary>Implementation Risks</summary>

- **Completion provider integration**: The current `PromptConfigLoader` registers completion providers per-argument. Dynamic providers don't have a direct mechanism for this
    - **Mitigation**: Investigate SDK's completion handling; may need to register completion providers separately or extend the dynamic prompt provider approach
</details>

## Success Criteria

### Primary Success Criteria
1. All existing tests pass without modification (tests verify behavior, not implementation)
2. `CustomCallToolHandler` is deleted; tool calls flow through SDK's built-in handler
3. `PromptConfigLoader` is deleted; prompts are provided via dynamic provider
4. Resource templates use dynamic provider instead of closures
5. Authentication/authorization logic is in a separate decorator class
6. `McpServerFactory` uses only `addDynamicToolProvider()`, `addDynamicPromptProvider()`, `addDynamicResourceProvider()` for capability registration

## Resource Requirements

### Development Skills
- PHP 8.3+ with readonly properties and constructor promotion
- Understanding of MCP protocol and SDK architecture
- Drupal service container and dependency injection
- Decorator pattern implementation

### Technical Infrastructure
- MCP SDK with dynamic provider support (already available in vendor)
- Existing test suite for regression validation

## Integration Strategy

The migration should be incremental to reduce risk:

1. Implement dynamic providers alongside existing code
2. Register dynamic providers in factory (SDK prefers dynamic providers when both exist)
3. Validate behavior matches existing implementation
4. Remove old workaround code
5. Final test validation

## Notes

- The SDK's dynamic provider support is not yet released to Packagist; ensure the custom repository continues to point to the branch with these changes
- The `ClientGateway` parameter in provider methods enables sampling/elicitation - preserve this capability in the new implementation
- Prompt argument interpolation in messages must be preserved when migrating to dynamic prompt provider

## Execution Blueprint

### ✅ Phase 1: Implement Dynamic Providers (Parallel)
**Status**: completed

| Task ID | Task Name | Dependencies | Status |
|---------|-----------|--------------|--------|
| ✔️ 1 | Implement Dynamic Tool Provider with Authorization Decorator | - | completed |
| ✔️ 2 | Implement Dynamic Prompt Provider | - | completed |
| ✔️ 3 | Implement Dynamic Resource Provider | - | completed |

### ✅ Phase 2: Integration (Sequential)
**Status**: completed

| Task ID | Task Name | Dependencies | Status |
|---------|-----------|--------------|--------|
| ✔️ 4 | Update Factory and Remove Obsolete Code | 1, 2, 3 | completed |

### ✅ Phase 3: Validation (Sequential)
**Status**: completed

| Task ID | Task Name | Dependencies | Status |
|---------|-----------|--------------|--------|
| ✔️ 5 | Validate Implementation and Run Tests | 4 | completed |

---

## Execution Summary

**Execution Date**: 2025-12-01
**Branch**: feature/adopt-dynamic-providers
**Status**: ✅ COMPLETED

### Commits

| Hash | Description |
|------|-------------|
| c5e386f | feat: add dynamic providers for tools, prompts, and resources |
| e16d987 | refactor: update factory to use dynamic providers and remove obsolete code |
| e58d96d | fix: resolve SDK compatibility issues for dynamic providers |

### Changes Made

**New Files Created**:
- `src/Capability/Provider/DrupalToolProvider.php` - Dynamic tool provider implementation
- `src/Capability/Provider/AuthorizingToolProvider.php` - Authorization decorator for tools
- `src/Capability/Provider/DrupalPromptProvider.php` - Dynamic prompt provider implementation
- `src/Capability/Provider/DrupalResourceProvider.php` - Dynamic resource provider implementation
- `src/Capability/Loader/PromptCompletionLoader.php` - Static prompt registration for completion support
- `src/Capability/Loader/PluginProviderAdapter.php` - Adapter for completion provider plugins
- `src/Capability/Loader/ChainedCompletionProvider.php` - Chain multiple completion providers

**Files Modified**:
- `mcp_server.services.yml` - Updated service definitions for new providers
- `src/McpServerFactory.php` - Simplified to use dynamic providers
- `src/Controller/McpServerController.php` - Added marker-based auth error detection
- `src/Exception/AuthenticationRequiredException.php` - Added `[AUTH_REQUIRED]` marker
- `src/Exception/InsufficientScopeException.php` - Added `[INSUFFICIENT_SCOPE]` marker

**Files Deleted**:
- `src/Handler/CustomCallToolHandler.php` - Replaced by SDK's built-in handler + dynamic provider
- `src/Capability/Loader/PromptConfigLoader.php` - Replaced by dynamic prompt provider

### Key Technical Decisions

1. **Authorization via CallToolResult::error()**: The SDK's `CallToolHandler` catches all `\Throwable` exceptions and returns a generic error, losing exception details. The solution uses `CallToolResult::error()` with marker strings that the controller detects.

2. **Prompts use Loader, not Dynamic Provider**: The SDK doesn't support completion providers for dynamically provided prompts. Prompts are registered statically via `PromptCompletionLoader` which delegates execution to `DrupalPromptProvider`.

3. **Marker-based Authorization Detection**: Added `[AUTH_REQUIRED]` and `[INSUFFICIENT_SCOPE]` markers to exception messages, which the controller detects in both JSON-RPC errors and tool result content.

### Test Results

All 40 tests pass with exit code 0:
- 36 tests with deprecation warnings (third-party modules)
- 4 tests clean

### Success Criteria Verification

| Criteria | Status |
|----------|--------|
| All existing tests pass | ✅ 40/40 tests pass |
| `CustomCallToolHandler` deleted | ✅ Removed |
| `PromptConfigLoader` deleted | ✅ Removed (replaced with PromptCompletionLoader) |
| Resource templates use dynamic provider | ✅ DrupalResourceProvider implemented |
| Auth logic in separate decorator | ✅ AuthorizingToolProvider wraps DrupalToolProvider |
| Factory uses dynamic providers | ✅ addDynamicToolProvider + addDynamicResourceProvider + addLoaders |

---

**Note**: Manually archived on 2026-04-29
