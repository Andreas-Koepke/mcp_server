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

A subscriber may also observe JSON-RPC auth-error codes (`-32001`) on
outbound responses and set HTTP 401 with a
`WWW-Authenticate: Bearer realm="mcp_server"` header — the OAuth2
companion project does this, but core does not.

## Who produces the denials

Subscribers on `Mcp\Event\RequestEvent`. Custom modules (or the OAuth2
companion project) contribute their own subscribers for site-specific
policy.

Core ships none — with no auth subscriber installed, authorization
passes through untouched and the controller relies solely on Drupal's
route `_auth` providers and the `access mcp server` permission.
