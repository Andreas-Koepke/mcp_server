# PRD 1: MCP Server Authentication Infrastructure

**Status:** Draft
**Version:** 1.0
**Dependencies:** None
**Related PRDs:** PRD 2 (OAuth Scope Management), PRD 3 (OAuth Metadata & Discovery)

## Executive Summary

This PRD covers the foundational authentication infrastructure for the MCP Server module. It enables per-tool authentication configuration (required/optional/disabled) and enforces these requirements using Drupal's existing authentication mechanisms. OAuth scope management and metadata discovery are intentionally excluded and covered in separate PRDs.

## Background

### Problem Statement

The MCP Server module currently has no mechanism to:
- Configure authentication requirements per tool
- Enforce authentication before tool execution
- Handle unauthenticated requests appropriately
- Distinguish between public tools and protected tools

### Goals

1. Enable per-tool authentication mode configuration
2. Enforce authentication requirements before tool execution
3. Support three authentication modes: required, optional, disabled
4. Provide clear error responses when authentication fails
5. Integrate with Drupal's existing authentication layer

### Non-Goals (Deferred to Other PRDs)

- OAuth scope assignment and validation (PRD 2)
- RFC 9728 metadata integration (PRD 3)
- Client discovery of authentication requirements (PRD 3)
- Scope aggregation and caching (PRD 3)

## User Stories

### As a Site Administrator

- I want to mark sensitive tools as authentication-required so that only logged-in users can execute them
- I want to mark some tools as optional authentication so that both anonymous and authenticated users can use them
- I want to disable authentication for public tools so they are always accessible
- I want a simple UI to configure authentication per tool

### As a Tool Developer

- I want tools to automatically enforce authentication before execution
- I want to know the current user's authentication status in my tool code
- I want clear error messages when unauthenticated users try to access protected tools

### As an MCP Client

- I want clear error responses when I try to access a tool without authentication
- I want to know that authentication was the reason for rejection (not authorization/scopes)

## Requirements

### Functional Requirements

#### FR-1: Authentication Mode Configuration

**Priority:** P0 (Must Have)

Each MCP Tool Configuration entity must support an authentication mode field:

**Field Properties:**
- Type: String (select list)
- Machine name: `authentication_mode`
- Allowed values: `required`, `optional`, `disabled`
- Default value: `optional`
- Required: Yes
- Admin label: "Authentication Mode"

**Validation:**
- Must be one of the three allowed values
- Cannot be empty

#### FR-2: Authentication Mode Behaviors

**Priority:** P0 (Must Have)

**Required Mode:**
- Reject requests where current user is anonymous
- Return HTTP 401 Unauthorized
- Include WWW-Authenticate header with realm
- User context must be authenticated (Drupal uid > 0)

**Optional Mode:**
- Allow requests from both authenticated and anonymous users
- Do not reject based on authentication status
- User context reflects actual authentication state
- Tool can check `$this->currentUser->isAnonymous()` to adjust behavior

**Disabled Mode:**
- Skip all authentication checks
- Execute regardless of user authentication status
- Fastest path (no validation overhead)

#### FR-3: Route Protection

**Priority:** P0 (Must Have)

MCP tool execution routes must:
- Use Drupal's `_auth: ['oauth2']` route option to enable OAuth authentication
- Simple OAuth will validate Bearer tokens if present
- Simple OAuth will set user context based on valid tokens
- If no token or invalid token, user remains anonymous

**Note:** This PRD only uses OAuth for authentication (yes/no), not authorization (scope validation).

#### FR-4: McpBridgeService Integration

**Priority:** P0 (Must Have)

Before tool execution, McpBridgeService must:
1. Load the tool's McpToolConfig entity
2. Check the authentication_mode field
3. Based on mode:
   - **required**: Reject if `$this->currentUser->isAnonymous()` is TRUE
   - **optional**: Allow execution regardless
   - **disabled**: Skip all checks

#### FR-5: Error Handling

**Priority:** P0 (Must Have)

**Authentication Required Error:**
- JSON-RPC error code: -32001
- Message: "Authentication required"
- HTTP status: 401
- WWW-Authenticate header: `Bearer realm="mcp_server"`

**Error Response Format:**
```json
{
  "jsonrpc": "2.0",
  "error": {
    "code": -32001,
    "message": "Authentication required",
    "data": {
      "tool": "tool_name",
      "authentication_mode": "required"
    }
  },
  "id": null
}
```

#### FR-6: Entity Schema Updates

**Priority:** P0 (Must Have)

**McpToolConfig Entity:**
- Add `authentication_mode` property (string)
- Add `getAuthenticationMode()` method
- Add `setAuthenticationMode(string $mode)` method with validation
- Add `requiresAuthentication()` helper method (returns true if mode is required/optional)
- Update config_export to include authentication_mode

**Configuration Schema:**
- Add schema definition for authentication_mode field
- Include constraints and default value

### Non-Functional Requirements

#### NFR-1: Performance

- Authentication check must add minimal overhead (< 5ms)
- No database queries for disabled mode
- Cache McpToolConfig entities

#### NFR-2: Security

- Never expose why authentication failed beyond "Authentication required"
- Log authentication failures for audit
- Follow Drupal security best practices

#### NFR-3: Consistency

- All tools must have explicit McpToolConfig entities
- Clear default behavior (optional authentication)
- Consistent API patterns

#### NFR-4: Maintainability

- Clear separation between authentication (this PRD) and authorization (PRD 2)
- Reuse Drupal's authentication infrastructure
- Follow Drupal coding standards

## Technical Architecture

### Components

#### 1. McpToolConfig Entity Extensions

**Purpose:** Store authentication mode per tool

**New Properties:**
```php
protected string $authentication_mode = 'optional';
```

**New Methods:**
```php
public function getAuthenticationMode(): string;
public function setAuthenticationMode(string $mode): static;
public function requiresAuthentication(): bool;
```

**Validation:**
- setAuthenticationMode() throws InvalidArgumentException if mode not in allowed values

#### 2. McpToolConfigForm Updates

**Purpose:** UI for configuring authentication mode

**New Form Element:**
- Type: Select
- Options: Required, Optional, Disabled
- Default: Optional
- Help text explaining each mode

**Form Location:**
- Add after "Description" field
- Before "Status" checkbox

#### 3. McpBridgeService Authentication Check

**Purpose:** Enforce authentication before tool execution

**Logic Flow:**
```
1. Load McpToolConfig for tool
2. Get authentication_mode
3. If mode === 'disabled':
     Skip to tool execution
4. If mode === 'required':
     If currentUser->isAnonymous():
       Throw AuthenticationRequiredException
5. Execute tool with current user context
```

**Dependencies:**
- CurrentUser service
- EntityTypeManager
- Logger

#### 4. Route Configuration

**Purpose:** Enable OAuth authentication on MCP routes

**Changes to mcp_server.routing.yml:**
```yaml
options:
  _auth: ['oauth2']
```

Simple OAuth handles:
- Bearer token extraction from Authorization header
- Token validation (expiration, signature, revocation)
- Setting user context based on token's user_id

### Data Flow

#### Authentication Flow (Required Mode)

```
1. MCP client sends request (may include Authorization: Bearer {token})
2. Drupal routing layer receives request
3. Simple OAuth middleware checks for Bearer token
4. If valid token: Set user context to token's user
5. If no/invalid token: User remains anonymous
6. Request reaches McpBridgeService
7. Load tool's McpToolConfig
8. Check authentication_mode === 'required'
9. Check if currentUser->isAnonymous()
10. If anonymous: Throw AuthenticationRequiredException (401)
11. If authenticated: Execute tool
```

#### Authentication Flow (Optional Mode)

```
1-6. Same as above
7. Load tool's McpToolConfig
8. Check authentication_mode === 'optional'
9. Execute tool regardless of authentication status
10. Tool can check currentUser->isAnonymous() to adjust behavior
```

#### Authentication Flow (Disabled Mode)

```
1-6. Same as above
7. Load tool's McpToolConfig
8. Check authentication_mode === 'disabled'
9. Execute tool immediately (skip all checks)
```

## Configuration Schema

### mcp_server.mcp_tool_config.*

```yaml
authentication_mode:
  type: string
  label: 'Authentication Mode'
  description: 'Controls whether authentication is required, optional, or disabled'
  constraints:
    AllowedValues:
      - required
      - optional
      - disabled
  default: optional
```

## User Interface

### McpToolConfigForm

**Authentication Mode Field:**

```
Label: Authentication Mode
Type: Select dropdown
Options:
  - Required (only authenticated users can execute)
  - Optional (both authenticated and anonymous users can execute)
  - Disabled (skip authentication checks)
Default: Optional
Help text: "Control whether this tool requires user authentication"
```

**Visual Design:**
- Clear labels for each option
- Help text explaining the difference
- Default selection highlighted

## Testing Requirements

### Unit Tests

**McpToolConfig Entity:**
- Test getAuthenticationMode() returns correct value
- Test setAuthenticationMode() accepts valid values
- Test setAuthenticationMode() rejects invalid values
- Test requiresAuthentication() returns true for required/optional
- Test requiresAuthentication() returns false for disabled
- Test default value is 'optional'

### Kernel Tests

**Entity Storage:**
- Test authentication_mode field persists correctly
- Test config export includes authentication_mode
- Test entity creation with authentication_mode
- Test entity update changes authentication_mode

### Functional Tests

**Authentication Enforcement:**
- Test tool with required mode rejects anonymous users (401)
- Test tool with required mode allows authenticated users
- Test tool with optional mode allows both anonymous and authenticated
- Test tool with disabled mode allows all requests
- Test WWW-Authenticate header present on 401 and 403 responses
- Test error response format matches specification

**Form Testing:**
- Test form displays authentication_mode field
- Test form validation accepts valid values
- Test form saves authentication_mode correctly
- Test default value is selected

## Dependencies

### Required Modules

- drupal/tool (^1.0) - Tool API
- drupal/simple_oauth (^6.0) - OAuth authentication
- e0ipso/simple_oauth_21 (^1) - OAuth 2.1 features

**Note:** While simple_oauth is required, this PRD only uses it for authentication (token validation), not authorization (scope checking).

## Success Metrics

1. All tools can be configured with authentication modes
2. Authentication requirements are enforced before tool execution
3. Clear error messages for authentication failures
4. No performance degradation on tool execution
5. 100% test coverage for authentication logic
6. Zero breaking changes to existing tools

## Risks and Mitigations

### Risk: Breaking Existing Tools

**Mitigation:** Default to 'optional' mode, which maintains current behavior (no authentication enforcement).

### Risk: Performance Impact

**Mitigation:**
- Cache McpToolConfig entities
- Skip all checks for 'disabled' mode
- Minimal overhead for authentication check (< 5ms)

### Risk: Confusing UI

**Mitigation:**
- Clear labels and help text
- Visual indicators in tool list
- Documentation with examples

## Out of Scope (Future PRDs)

The following are intentionally excluded from this PRD:

### PRD 2: OAuth Scope Management
- Scope field on McpToolConfig
- Scope validation service
- Scope-specific error handling
- Fine-grained authorization

### PRD 3: OAuth Metadata & Discovery
- Scope aggregation service
- RFC 9728 metadata integration
- Tool metadata extension (authorization field)
- Client discovery mechanisms

## Glossary

- **Authentication**: Verifying the identity of a user (who are you?)
- **Authorization**: Verifying permissions of a user (what can you do?) - Not in this PRD
- **Bearer Token**: OAuth access token in Authorization header
- **Simple OAuth**: Drupal module providing OAuth 2.0 server
- **MCP**: Model Context Protocol
- **Tool API**: Drupal module for well-defined actions

## Appendices

### Appendix A: Error Code Reference

- **401**: HTTP status for unauthenticated requests
- **403**: HTTP status for authorization failures (PRD 2)

### Appendix B: Example Tool Configurations

**Public Tool (Always Accessible):**
- Tool ID: `cache.rebuild`
- Authentication Mode: Disabled
- Behavior: Anyone can execute, no authentication checks

**Protected Tool (Auth Required):**
- Tool ID: `user.delete`
- Authentication Mode: Required
- Behavior: Only authenticated users can execute, anonymous users get 401

**Flexible Tool (Works Either Way):**
- Tool ID: `content.list`
- Authentication Mode: Optional
- Behavior: Anonymous and authenticated users can execute. Tool implementation can check `currentUser->isAnonymous()` to return different data (e.g., only published content for anonymous users, all content for authenticated users)

### Appendix C: Implementation Checklist

- [ ] Add authentication_mode property to McpToolConfig entity
- [ ] Update config schema with authentication_mode field
- [ ] Add entity methods (get/set/requiresAuthentication)
- [ ] Update McpToolConfigForm with authentication_mode field
- [ ] Add `_auth: ['oauth2']` to MCP routes
- [ ] Implement authentication check in McpBridgeService
- [ ] Add AuthenticationRequiredException class
- [ ] Implement error handling with 401 response
