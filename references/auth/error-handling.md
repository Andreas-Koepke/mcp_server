# Auth Error Handling

How authorization failures become HTTP responses.

Auth errors originate as event denials in `McpAuthorizeCallEvent`
subscribers, are converted to `McpAuthorizationDeniedException` by
`CustomCallToolHandler`, and propagate to the controller for HTTP
status translation.

## Error chain

```
Subscriber denies McpAuthorizeCallEvent (status 401, reason authentication_required)
  -> CustomCallToolHandler throws McpAuthorizationDeniedException(401)
    -> McpServerController catches and returns HTTP 401

Subscriber denies McpAuthorizeCallEvent (status 403, reason insufficient_scope)
  -> CustomCallToolHandler throws McpAuthorizationDeniedException(403)
    -> McpServerController catches and returns HTTP 403
```

## Key classes

- `McpAuthorizeCallEvent` (`src/Event/McpAuthorizeCallEvent.php`)
- `McpAuthorizationDeniedException` (`src/Exception/McpAuthorizationDeniedException.php`)
- `AuthenticationErrorSubscriber`
  (`modules/mcp_server_oauth/src/EventSubscriber/AuthenticationErrorSubscriber.php`) —
  observes JSON-RPC auth-error codes (`-32001`) on outbound responses
  and sets HTTP 401 with the `WWW-Authenticate: Bearer realm="mcp_server"`
  header when OAuth is enabled.

## Who produces the denials

Subscribers on `McpAuthorizeCallEvent`. The shipped
`mcp_server_oauth` submodule contributes `McpAuthorizeOAuthSubscriber`;
custom modules may contribute their own subscribers for site-specific
policy.

Core ships none — when `mcp_server_oauth` is disabled (or not installed),
authorization passes through untouched and the controller relies solely
on Drupal's route `_auth` providers and `access mcp server` permission.
