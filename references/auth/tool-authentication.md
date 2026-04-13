# Tool Authentication

How OAuth2 protects individual MCP tools.

Each `McpToolConfig` has an `authentication_mode` field:

| Mode | Behavior |
|------|----------|
| `required` | Bearer token must be present with all required scopes |
| `optional` | Allows both authenticated and anonymous (not fully differentiated from `disabled`) |
| `disabled` | No authentication checks |

## Validation flow

`McpBridgeService::executeMcpTool()` checks the mode before execution:
1. Loads the `McpToolConfig` for the requested MCP tool name
2. If `required`: calls `validateToolScopes()` → uses `OAuthScopeValidator`
3. `OAuthScopeValidator` (`src/Service/OAuthScopeValidator.php`) extracts Bearer token
   from the request, validates it via Simple OAuth's `ResourceServer`, loads the
   `oauth2_token` entity, and returns scope names
4. Compares token scopes against tool's required scopes

## Exceptions

- Missing or invalid token → `AuthenticationRequiredException` (code -32001)
- Valid token but missing scopes → `InsufficientScopeException` (includes missing scopes)
