---
id: 10
summary: "Expose argument descriptions and titles in MCP prompts by replacing dynamic closure generation with a custom request handler"
created: 2025-01-17
---

# Plan: Add Argument Descriptions and Title Support for MCP Prompts

## Original Work Order
> I want to add support in the configuration entity for MCP prompts to include optionally the human readable name for the argument of the prompt and a description for the argument of the prompt. Also, do a research of the protocol and find out about any other implementation gaps between the protocol at MCP and the implementation when it comes to prompts. Things like messages and other metadata that might be missing and we want to implement.

## Executive Summary

The current MCP prompt implementation has a critical limitation: argument descriptions stored in `McpPromptConfig` entities are not exposed via the MCP protocol. This occurs because the SDK's `ArrayLoader` discovers arguments through PHP reflection on handler closures, extracting descriptions from PHPDoc comments. Since our `PromptHandlerFactory` dynamically generates closures using `eval()`, PHPDoc cannot be added, resulting in `null` descriptions.

Additionally, the MCP protocol supports a **`title` field** for prompts (distinct from `name` and `description`), which is currently stored in configuration but not properly exposed.

The solution is to bypass the SDK's reflection-based argument discovery entirely by implementing a custom `GetPromptHandler` that directly constructs `PromptArgument` objects from configuration data, ensuring all metadata (descriptions, titles) is properly exposed.

## Context

### Current State
- **Argument descriptions exist** in `McpPromptConfig` entities but are **not exposed** via MCP protocol
- **Title field** exists in configuration but SDK registration may not use it properly
- Current implementation uses `PromptHandlerFactory` with dynamic closure generation
- SDK's `ArrayLoader` uses reflection to discover arguments from handler parameters
- PHPDoc cannot be added to dynamically generated closures, so descriptions are always `null`

### Target State
- Argument descriptions from configuration are properly exposed in `prompts/list` responses
- Prompt titles are correctly exposed as separate from names
- Custom handler bypasses SDK reflection, using configuration data directly
- All MCP protocol fields for prompts are supported (name, title, description, arguments with full metadata)

### Background

**MCP Protocol Specification** (based on research):

**Prompt Metadata:**
- `name` (string, required) - Unique identifier
- `title` (string, optional) - Human-readable display name
- `description` (string, optional) - Explanation of prompt purpose
- `arguments` (array, optional) - Customization parameters
- `icons` (array, optional) - Visual representations (supported by SDK but not implemented)
- `_meta` (object, optional) - Additional metadata (supported by SDK but not implemented)

**Argument Structure:**
- `name` (string, required) - Identifier
- `description` (string, optional) - Explanation of the argument
- `required` (boolean, optional) - Whether argument is mandatory

**Message Structure:**
- `role` (string) - "user" or "assistant"
- `content` (object) - Text, image, audio, or embedded resource

**Current Implementation Gaps:**
1. ❌ Argument descriptions not exposed (stored but lost in translation)
2. ❌ Title field not properly used
3. ❌ Icons not implemented
4. ❌ `_meta` not implemented
5. ✅ Messages structure fully implemented
6. ✅ Content types (text, image, audio, resource) fully implemented

## Technical Implementation Approach

### Component 1: Custom GetPromptHandler
**Objective**: Replace SDK's reflection-based argument discovery with direct configuration-based registration

Create `GetPromptRequestHandler` that:
1. Intercepts `prompts/get` requests before SDK's default handler
2. Loads prompt configuration from `McpBridgeService`
3. Constructs `PromptArgument` objects directly from configuration (including descriptions)
4. Builds complete prompt response with all metadata
5. Returns proper MCP protocol response

This bypasses the entire reflection pipeline in `ArrayLoader`.

### Component 2: Update Prompt Registration
**Objective**: Simplify prompt registration since arguments are no longer discovered via reflection

Modify `McpServerFactory`:
1. Remove `PromptHandlerFactory` dependency (no longer needed)
2. Register prompts with simple message-returning handlers
3. Arguments will be registered separately through custom handler

### Component 3: Enhanced Configuration Support
**Objective**: Ensure configuration entity supports all protocol fields

Update `McpPromptConfig` if needed:
1. Verify `title` field is properly exported and used
2. Add optional `icons` array support (future enhancement)
3. Add optional `_meta` object support (future enhancement)

## Risk Considerations and Mitigation Strategies

### Technical Risks
- **SDK compatibility**: Bypassing SDK's built-in handlers may cause integration issues
    - **Mitigation**: Custom handler runs before SDK handler using request handler priority; SDK handler never executes

- **Breaking changes**: Removing `PromptHandlerFactory` changes service dependencies
    - **Mitigation**: Since module is unreleased, no backward compatibility needed

### Implementation Risks
- **Complex handler logic**: Custom handler must properly format MCP responses
    - **Mitigation**: Follow SDK's response format exactly; extensive testing with MCP Inspector

- **Argument passing**: Arguments from client must reach message templates
    - **Mitigation**: Handler extracts arguments from request and passes to bridge service

## Success Criteria

### Primary Success Criteria
1. Argument descriptions from configuration appear in `prompts/list` responses
2. Prompt titles are correctly exposed distinct from names
3. All existing prompt functionality continues to work
4. MCP Inspector displays argument descriptions in UI

### Quality Assurance Metrics
1. Integration tests verify descriptions in protocol responses
2. All existing tests continue to pass
3. Code follows project style guidelines
4. PHPStan analysis passes

## Resource Requirements

### Development Skills
- PHP 8.3+ with MCP SDK internals knowledge
- Understanding of Drupal request handling and services
- Knowledge of MCP protocol specification

### Technical Infrastructure
- MCP SDK with custom request handler support
- Existing mcp_server module codebase
- MCP Inspector for testing

## Notes
- This approach is cleaner than trying to work around reflection limitations
- Custom handler gives full control over prompt metadata exposure
- Future enhancements (icons, _meta) can be added to the same handler
- Removing `PromptHandlerFactory` simplifies the codebase
