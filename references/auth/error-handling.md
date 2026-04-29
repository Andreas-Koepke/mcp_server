# Auth Error Handling

How authorization failures become HTTP responses.

Auth errors originate when a subscriber on the SDK's
`Mcp\Event\RequestEvent` throws `McpAuthorizationDeniedException`. The
exception unwinds out of the SDK and is caught by the controller, which
translates the carried status into an HTTP response.

## Error chain

```
Subscriber on Mcp\Event\RequestEvent throws
  McpAuthorizationDeniedException('authentication_required', 401)
  -> McpServerController catches and returns HTTP 401

Subscriber on Mcp\Event\RequestEvent throws
  McpAuthorizationDeniedException('insufficient_scope', 403)
  -> McpServerController catches and returns HTTP 403
```

## Key classes

- `Mcp\Event\RequestEvent` (vendored SDK)
- `McpAuthorizationDeniedException` (`src/Exception/McpAuthorizationDeniedException.php`)
- `AuthenticationErrorSubscriber`
  (`modules/mcp_server_oauth/src/EventSubscriber/AuthenticationErrorSubscriber.php`) —
  observes JSON-RPC auth-error codes (`-32001`) on outbound responses
  and sets HTTP 401 with the `WWW-Authenticate: Bearer realm="mcp_server"`
  header when OAuth is enabled.

## Who produces the denials

Subscribers on `Mcp\Event\RequestEvent`. The shipped `mcp_server_oauth`
submodule contributes `McpAuthorizeOAuthSubscriber`; custom modules may
contribute their own subscribers for site-specific policy.

Core ships none — when `mcp_server_oauth` is disabled (or not installed),
authorization passes through untouched and the controller relies solely
on Drupal's route `_auth` providers and `access mcp server` permission.
