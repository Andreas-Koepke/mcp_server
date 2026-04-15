# Tool Authentication

How OAuth2 protects individual MCP tools.

Each `McpToolConfig` has an `authentication_mode` field:

| Mode | Behavior |
|------|----------|
| `required` | Bearer token must be present with all required scopes |
| `optional` | Allows both authenticated and anonymous (not fully differentiated from `disabled`) |
| `disabled` | No authentication checks |

## Validation flow

`OAuthScopeEnforcementSubscriber` listens for `McpAuthorizeCallEvent` and checks the
mode before execution:
1. Extracts the `McpToolConfig` from the event's `McpOperationDescriptor`
2. If `required`: calls `OAuthScopeValidator::extractTokenScopes()` to get the bearer
   token's scopes, then validates them against the tool's required scopes
3. If token is missing and mode is `required`: denies with HTTP 401
4. If token scopes are insufficient: denies with HTTP 403

## Exceptions

- Missing or invalid token -> `McpAuthorizeCallEvent::deny()` with status 401
- Valid token but missing scopes -> `McpAuthorizeCallEvent::deny()` with status 403

These denials cause `CustomCallToolHandler` to throw
`McpAuthorizationDeniedException`, which propagates to the controller for HTTP
response conversion.
