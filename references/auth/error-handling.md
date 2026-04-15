# Auth Error Handling

How authorization failures become proper HTTP responses.

Auth errors originate as event denials in `McpAuthorizeCallEvent` subscribers, are
converted to `McpAuthorizationDeniedException` by `CustomCallToolHandler`, and
propagate to the controller for HTTP status code translation.

## Error chain

```
Subscriber denies McpAuthorizeCallEvent (status 401)
  -> CustomCallToolHandler throws McpAuthorizationDeniedException(401)
    -> McpServerController catches and returns HTTP 401

Subscriber denies McpAuthorizeCallEvent (status 403)
  -> CustomCallToolHandler throws McpAuthorizationDeniedException(403)
    -> McpServerController catches and returns HTTP 403
```

## Key classes

- `McpAuthorizeCallEvent` (`src/Event/McpAuthorizeCallEvent.php`)
- `McpAuthorizationDeniedException` (`src/Exception/McpAuthorizationDeniedException.php`)
- `OAuthScopeEnforcementSubscriber` (`src/EventSubscriber/OAuthScopeEnforcementSubscriber.php`)
