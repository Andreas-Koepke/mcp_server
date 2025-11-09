# PRD 2: MCP Server OAuth Scope Management

**Status:** Draft
**Version:** 1.0
**Dependencies:** PRD 1 (Authentication Infrastructure)
**Related PRDs:** PRD 3 (OAuth Metadata & Discovery)

## Executive Summary

This PRD extends the authentication infrastructure from PRD 1 with OAuth scope-based authorization. It enables fine-grained access control by allowing tools to declare required OAuth scopes and validating that authenticated users possess those scopes. This PRD focuses solely on scope validation; metadata discovery and aggregation are covered in PRD 3.

## Background

### Problem Statement

After implementing PRD 1, we can authenticate users but cannot enforce fine-grained permissions. We need to:
- Assign OAuth scopes to tools
- Extract scopes from validated OAuth tokens
- Validate user scopes against tool requirements
- Provide clear errors when users lack required scopes

### Goals

1. Enable OAuth scope assignment per tool
2. Extract scopes from authenticated OAuth tokens
3. Validate token scopes against tool requirements
4. Provide detailed error responses for insufficient scopes
5. Follow patterns from jsonrpc_mcp module

### Non-Goals (Deferred to PRD 3)

- Scope aggregation across all tools
- RFC 9728 metadata integration
- Client discovery of supported scopes
- Scope caching and optimization

## Dependencies

### Hard Dependencies

**PRD 1 Must Be Completed:**
- McpToolConfig entity exists
- authentication_mode field is functional
- Authentication enforcement is working
- Route protection with `_auth: ['oauth2']` is enabled

**Why:** This PRD extends authentication with authorization. Without PRD 1's authentication infrastructure, scope validation is meaningless.

## User Stories

### As a Site Administrator

- I want to assign OAuth scopes to tools so I can control which authenticated users can execute them
- I want to select from existing OAuth scopes in the system
- I want to require multiple scopes for a single tool
- I want clear error messages when users lack required scopes

### As a Tool Developer

- I want to know which scopes a user has so I can make authorization decisions
- I want automatic scope validation before my tool executes
- I want detailed error messages showing which scopes are missing

### As an MCP Client

- I want clear error responses showing which scopes I'm missing
- I want to know my current scopes when authorization fails
- I want to distinguish authentication failures (401) from authorization failures (403)

## Requirements

### Functional Requirements

#### FR-1: Scope Field on McpToolConfig

**Priority:** P0 (Must Have)

Add a scopes field to McpToolConfig entity:

**Field Properties:**
- Machine name: `scopes`
- Type: Array of scope IDs (strings)
- Cardinality: Unlimited
- Required: No
- Default: Empty array
- Storage: Use Simple OAuth's scope reference pattern

**Behavior:**
- If authentication_mode is 'disabled', scopes field is ignored
- If authentication_mode is 'required' or 'optional', scopes are validated when user is authenticated
- Empty scopes array means no scope restrictions (any authenticated user can execute)

#### FR-2: Scope Selection UI

**Priority:** P0 (Must Have)

McpToolConfigForm must provide scope selection:

**Field Type:**
- Use Simple OAuth's scope entity reference pattern
- Multi-select interface
- Show scope name and description
- Filter to only show active scopes

**Conditional Display:**
- Only show when authentication_mode is 'required' or 'optional'
- Hide when authentication_mode is 'disabled'

**Validation:**
- Warn (not block) if authentication_mode is 'required'/'optional' but no scopes selected
- Validate that selected scope IDs exist in the system

#### FR-3: OAuth Token Scope Extraction

**Priority:** P0 (Must Have)

Create OAuthScopeValidator service to extract scopes from tokens:

**Pattern (from jsonrpc_mcp):**
1. Get Authorization header from current request
2. Extract Bearer token value
3. Load oauth2_token entity by token value
4. Check token is not revoked
5. Check token is not expired
6. Extract scopes from token's scopes field
7. Return array of scope IDs

**Edge Cases:**
- No Authorization header: Return empty array
- Invalid token format: Return empty array
- Token not found: Return empty array
- Token revoked: Return empty array
- Token expired: Return empty array

**Note:** Token validity is already checked by Simple OAuth middleware. This service extracts scopes from already-validated tokens.

#### FR-4: Scope Validation Logic

**Priority:** P0 (Must Have)

OAuthScopeValidator must validate scopes:

**Validation Method:**
```
validateScopes(requiredScopes: array, tokenScopes: array): ValidationResult
```

**Validation Logic:**
- ALL required scopes must be present in token scopes (AND logic, not OR)
- Calculate missing scopes: array_diff(required, token)
- Return validation result with:
  - isValid: boolean
  - missingScopes: array
  - requiredScopes: array
  - tokenScopes: array

#### FR-5: McpBridgeService Scope Enforcement

**Priority:** P0 (Must Have)

Extend McpBridgeService from PRD 1 with scope validation:

**Enhanced Authentication Check:**
```
1. Load McpToolConfig
2. Get authentication_mode
3. If mode === 'disabled':
     Execute tool (unchanged from PRD 1)
4. If mode === 'required':
     If user is anonymous:
       Throw AuthenticationRequiredException (401) - PRD 1
     Extract token scopes
     Validate against required scopes
     If insufficient scopes:
       Throw InsufficientScopeException (403)
5. If mode === 'optional':
     If user is anonymous:
       Execute tool (unchanged from PRD 1)
     If user is authenticated:
       Extract token scopes
       Validate against required scopes
       If insufficient scopes:
         Log warning (do NOT throw exception)
         Execute tool anyway
```

**Key Difference from PRD 1:**
- Required mode: Now checks BOTH authentication AND scopes
- Optional mode: Validates scopes if authenticated but allows execution anyway

#### FR-6: Error Handling for Insufficient Scopes

**Priority:** P0 (Must Have)

**Authorization Error Response:**
- JSON-RPC error code: -32003
- Message: "Insufficient OAuth scopes"
- HTTP status: 403
- WWW-Authenticate header: `Bearer error="insufficient_scope"`

**Error Response Format:**
```json
{
  "jsonrpc": "2.0",
  "error": {
    "code": -32003,
    "message": "Insufficient OAuth scopes",
    "data": {
      "tool": "widget.create",
      "required_scopes": ["widget:write", "widget:create"],
      "missing_scopes": ["widget:create"],
      "current_scopes": ["widget:write"]
    }
  },
  "id": null
}
```

#### FR-7: Entity Schema Updates

**Priority:** P0 (Must Have)

**McpToolConfig Entity:**
- Add `scopes` property (array)
- Add `getScopes()` method
- Add `setScopes(array $scopes)` method
- Update config_export to include scopes

**Configuration Schema:**
- Add scopes field definition
- Type: sequence of strings

### Non-Functional Requirements

#### NFR-1: Performance

- Scope extraction must be fast (< 10ms)
- Load oauth2_token entity only once per request
- Scope validation is simple array comparison (negligible overhead)

#### NFR-2: Security

- Never expose token values in logs or responses
- Never expose all user scopes in error responses (only missing ones)
- Log scope validation failures for audit
- Validate scope IDs exist in the system

#### NFR-3: Consistency

- Follow PRD 1's authentication patterns
- Follow Simple OAuth's scope patterns
- Use same scope entities as Simple OAuth

#### NFR-4: Maintainability

- Follow jsonrpc_mcp's scope extraction pattern exactly
- Clear separation between authentication (PRD 1) and authorization (this PRD)
- Reusable OAuthScopeValidator service

## Technical Architecture

### Components

#### 1. McpToolConfig Entity Extensions

**Purpose:** Store OAuth scopes per tool

**New Properties:**
```php
protected array $scopes = [];
```

**New Methods:**
```php
public function getScopes(): array;
public function setScopes(array $scopes): static;
```

**Dependencies:**
- Extends work from PRD 1
- No new external dependencies

#### 2. OAuthScopeValidator Service

**Purpose:** Extract and validate OAuth scopes from tokens

**Class:** `Drupal\mcp_server\Service\OAuthScopeValidator`

**Methods:**
```php
public function extractTokenScopes(Request $request): array;
public function validateScopes(array $required, array $token): ScopeValidationResult;
```

**ScopeValidationResult Value Object:**
```php
class ScopeValidationResult {
  public function __construct(
    public readonly bool $isValid,
    public readonly array $missingScopes,
    public readonly array $requiredScopes,
    public readonly array $tokenScopes,
  ) {}
}
```

**Dependencies:**
- EntityTypeManager (to load oauth2_token entities)
- RequestStack (to access current request)

**Service Definition:**
```yaml
mcp_server.oauth_scope_validator:
  class: Drupal\mcp_server\Service\OAuthScopeValidator
  arguments: ['@entity_type.manager', '@request_stack']
```

#### 3. McpToolConfigForm Scope Field

**Purpose:** UI for selecting OAuth scopes

**Implementation Options:**

**Option A: Entity Reference Field**
- Use Drupal's entity reference field
- Reference oauth2_scope entities
- Multi-value checkboxes/select

**Option B: Custom Widget (Recommended)**
- Follow Simple OAuth's pattern
- Use oauth2_scope_reference field type if available
- Direct reference to scope entities by ID

**Form Behavior:**
- Show only when authentication_mode !== 'disabled'
- Display scope name and description
- Support multiple selections

#### 4. McpBridgeService Scope Validation

**Purpose:** Enforce scope requirements before tool execution

**Enhanced Flow:**
```
McpBridgeService::callTool(toolId, params)
  → Load McpToolConfig
  → Get authentication_mode
  → Get required_scopes

  If mode === 'required':
    If user is anonymous:
      Throw AuthenticationRequiredException (401)

    token_scopes = scopeValidator->extractTokenScopes()
    validation = scopeValidator->validateScopes(required_scopes, token_scopes)

    If !validation->isValid:
      Throw InsufficientScopeException(validation)

  If mode === 'optional':
    If user is authenticated AND required_scopes not empty:
      token_scopes = scopeValidator->extractTokenScopes()
      validation = scopeValidator->validateScopes(required_scopes, token_scopes)

      If !validation->isValid:
        logger->warning('User lacks required scopes but tool allows optional auth')

  Execute tool
```

**New Dependencies:**
- Inject OAuthScopeValidator service

### Data Flow

#### Scope Validation Flow (Required Mode)

```
1. Client sends request with Authorization: Bearer {token}
2. Simple OAuth validates token, sets user context (from PRD 1)
3. Request reaches McpBridgeService
4. Load tool's McpToolConfig
5. Check authentication_mode === 'required'
6. Check currentUser->isAnonymous() === FALSE (from PRD 1)
7. Get required scopes from McpToolConfig
8. If required scopes is empty:
     Execute tool (no scope restrictions)
9. Extract token scopes:
     - Get Authorization header
     - Extract token value
     - Load oauth2_token entity by value
     - Check not revoked/expired
     - Get scopes field
     - Return array of scope IDs
10. Validate scopes:
     - Compare required vs token scopes
     - Calculate missing scopes
11. If missing scopes exist:
     - Throw InsufficientScopeException
     - Return 403 with detailed error
12. Execute tool with authenticated user context
```

#### Scope Validation Flow (Optional Mode)

```
1-6. Same as above
7. Check authentication_mode === 'optional'
8. If currentUser->isAnonymous():
     Execute tool (from PRD 1)
9. User is authenticated:
     Get required scopes
     If required scopes is empty:
       Execute tool
     Extract token scopes (same as step 9 above)
     Validate scopes (same as step 10 above)
     If missing scopes exist:
       Log warning (do not throw)
     Execute tool regardless
```

## Configuration Schema

### mcp_server.mcp_tool_config.*

```yaml
scopes:
  type: sequence
  label: 'OAuth Scopes'
  description: 'OAuth scopes required to execute this tool'
  sequence:
    type: string
    label: 'Scope ID'
```

## User Interface

### McpToolConfigForm Scope Field

**Field Properties:**
```
Label: Required OAuth Scopes
Type: Multi-select checkboxes
Description: "Select OAuth scopes required to execute this tool. Leave empty to allow any authenticated user."
Conditional Display: Only visible when authentication_mode is 'required' or 'optional'
```

**Scope Display Format:**
```
☐ widget:read - Read widget data
☐ widget:write - Create and update widgets
☐ widget:delete - Delete widgets
☐ content:publish - Publish content
```

**Validation Messages:**
- Warning: "No scopes selected. Any authenticated user will be able to execute this tool."
- Error: "Selected scope 'invalid_scope' does not exist in the system."

## Testing Requirements

### Unit Tests

**McpToolConfig Entity:**
- Test getScopes() returns empty array by default
- Test getScopes() returns set scopes
- Test setScopes() stores scopes correctly
- Test config export includes scopes

**OAuthScopeValidator:**
- Test extractTokenScopes() with valid token
- Test extractTokenScopes() with no header returns empty array
- Test extractTokenScopes() with invalid token returns empty array
- Test extractTokenScopes() with expired token returns empty array
- Test extractTokenScopes() with revoked token returns empty array
- Test validateScopes() with sufficient scopes returns isValid=true
- Test validateScopes() with missing scopes returns correct missing array
- Test validateScopes() with empty required array returns isValid=true

**ScopeValidationResult:**
- Test value object construction
- Test readonly properties
- Test serialization for logging

### Kernel Tests

**Token Scope Extraction:**
- Create oauth2_token entity with scopes
- Test extractTokenScopes() loads correct scopes
- Test token expiration check
- Test token revocation check

**Entity Persistence:**
- Test scopes field saves correctly
- Test scopes field loads correctly
- Test config export includes scopes
- Test empty scopes saves as empty array

### Functional Tests

**Scope Enforcement (Required Mode):**
- Tool with required scopes + sufficient token scopes = success
- Tool with required scopes + insufficient token scopes = 403 error
- Tool with required scopes + no scopes in token = 403 error
- Tool with no required scopes + any token = success
- Error response includes required_scopes, missing_scopes, current_scopes

**Scope Enforcement (Optional Mode):**
- Authenticated user with sufficient scopes = success
- Authenticated user with insufficient scopes = success (with warning logged)
- Anonymous user = success (from PRD 1)

**Form Testing:**
- Form displays scopes field when mode is 'required'
- Form displays scopes field when mode is 'optional'
- Form hides scopes field when mode is 'disabled'
- Form saves selected scopes correctly
- Form validation catches invalid scope IDs

## Dependencies

### Required from PRD 1

- McpToolConfig entity with authentication_mode
- Authentication enforcement in McpBridgeService
- Route protection with _auth: ['oauth2']
- AuthenticationRequiredException

### Required Modules

- drupal/simple_oauth (^6.0) - OAuth token entities and scope entities

## Success Metrics

1. Tools can declare required OAuth scopes
2. Token scopes are correctly extracted from validated tokens
3. Scope validation enforces requirements for required mode
4. Scope validation logs warnings for optional mode
5. Clear error messages show missing scopes
6. 100% test coverage for scope validation logic
7. Performance overhead < 10ms for scope validation


## Risks and Mitigations

### Risk: Complex Scope Selection UI

**Mitigation:**
- Use Simple OAuth's existing field type if available
- Clear help text and examples
- Warning message when no scopes selected

### Risk: Performance Impact of Token Lookup

**Mitigation:**
- Simple OAuth already validated token
- We only need to load entity and extract scopes
- Consider request-level caching if needed (future optimization)

### Risk: Confusing Optional Mode Behavior

**Mitigation:**
- Clear documentation
- Log warnings when scopes are insufficient
- Help text explaining "validates but doesn't block"

## Out of Scope (PRD 3)

The following are intentionally excluded from this PRD:

### Scope Aggregation
- OAuthScopeDiscoveryService
- Collecting scopes across all tools
- Caching aggregated scopes

### Metadata Integration
- RFC 9728 metadata endpoint
- ResourceMetadataSubscriber
- scopes_supported field

### Tool Metadata Extension
- Adding authorization field to tools/list response
- Client discovery of tool requirements

## Glossary

- **Scope**: OAuth permission string (e.g., "widget:write")
- **Authorization**: Verifying permissions (this PRD)
- **Authentication**: Verifying identity (PRD 1)
- **Token Scopes**: Scopes granted to an access token
- **Required Scopes**: Scopes declared necessary by a tool

## Appendices

### Appendix A: Scope Extraction Pattern (from jsonrpc_mcp)

```php
protected function getTokenScopes(Request $request): array {
  $authorization = $request->headers->get('Authorization');
  if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
    return [];
  }

  $token_value = substr($authorization, 7);

  try {
    $tokens = $this->entityTypeManager
      ->getStorage('oauth2_token')
      ->loadByProperties(['value' => $token_value]);

    if (empty($tokens)) {
      return [];
    }

    $token = reset($tokens);

    if ($token->isRevoked() || $token->get('expire')->value < time()) {
      return [];
    }

    $scopes_field = $token->get('scopes');
    $scope_ids = [];
    foreach ($scopes_field->getScopes() as $scope) {
      $scope_ids[] = $scope;
    }

    return $scope_ids;
  }
  catch (\Exception $e) {
    return [];
  }
}
```

### Appendix B: Error Code Reference

- **-32001**: Authentication Required (PRD 1)
- **-32003**: Insufficient Scopes (this PRD)
- **401**: Unauthenticated (PRD 1)
- **403**: Unauthorized/Forbidden (this PRD)

### Appendix C: Example Tool Configurations

**Public API Tool (No Scope Restrictions):**
- Tool ID: `content.list`
- Authentication Mode: Optional
- Required Scopes: (none)
- Behavior: Any authenticated user can execute (no scope restrictions)

**Protected Tool (Specific Scopes Required):**
- Tool ID: `widget.delete`
- Authentication Mode: Required
- Required Scopes: `widget:delete`, `widget:write`
- Behavior: User must have BOTH scopes to execute

**Flexible Tool (Scopes Validated but Optional):**
- Tool ID: `content.view`
- Authentication Mode: Optional
- Required Scopes: `content:read`
- Behavior: Anonymous users can execute. Authenticated users are checked for scopes (warning logged if missing, but execution allowed)
