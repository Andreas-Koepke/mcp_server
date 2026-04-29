# Authentication & Authorization

How tool calls are authorized and how OAuth2 protects MCP tools.

## Per-call authorization via the SDK request event

Per-call authorization rides on the SDK's `Mcp\Event\RequestEvent`. The
SDK dispatches it for every JSON-RPC request, *before* any handler runs.
A subscriber that rejects a `CallToolRequest` simply throws
`Drupal\mcp_server\Exception\McpAuthorizationDeniedException`; the
controller catches it and converts it into HTTP 401 or 403.

Core ships zero auth policy. Everything OAuth lives in the optional
`mcp_server_oauth` submodule. A site that wants a different scheme (API
keys, mTLS, role-based) writes its own subscriber for the same SDK
event.

### Key classes

| Class | Location | Purpose |
|-------|----------|---------|
| `Mcp\Event\RequestEvent` | `vendor/mcp/sdk` | SDK event fired before any handler runs |
| `McpAuthorizationDeniedException` | `src/Exception/` (core) | Thrown by a subscriber to deny a call; carries the HTTP status |
| `McpAuthorizeOAuthSubscriber` | `modules/mcp_server_oauth/src/EventSubscriber/` | OAuth2 scope enforcement |

### Dispatch flow

```
SDK Protocol::handleRequest()
  -> dispatches Mcp\Event\RequestEvent
    -> subscribers inspect the request
    -> a subscriber may throw McpAuthorizationDeniedException($reason, $httpStatus)
      -> McpServerController catches and translates to HTTP 401 or 403
  -> if no exception, runs the matching request handler (e.g. ReferenceHandler
     dispatching CallToolRequest to the registered RuntimeToolHandlerInterface)
```

### Reading per-tool policy

Subscribers that need per-tool policy load the tool's backing config
entity themselves. With `mcp_server_tool_bridge` enabled, MCP tool names
of the form `tool_api.<config_id>` map back to an `mcp_tool_config`
entity whose ID is `<config_id>`. The OAuth subscriber resolves that
mapping by scanning enabled `mcp_tool_config` entities. Tools without a
backing entity (static plugins like `echo`) are skipped.

## The `mcp_server_oauth` submodule

`mcp_server_oauth` wires OAuth2 scope enforcement into the SDK request
event. When enabled it:

1. Subscribes to `Mcp\Event\RequestEvent` via `McpAuthorizeOAuthSubscriber`.
2. For each `CallToolRequest`, locates the matching `mcp_tool_config`
   entity and reads its third-party settings under the
   `mcp_server_oauth` namespace. Keys: `authentication_mode`
   (`disabled` | `required`) and `scopes` (list of scope strings).
3. When `authentication_mode === 'required'`, validates the incoming
   Bearer token's scopes via `OAuthScopeValidator`. Missing token →
   throws with HTTP 401 and reason `authentication_required`. Token
   present but missing required scopes → throws with HTTP 403 and
   reason `insufficient_scope`.
4. Appends `'oauth2'` to the `mcp_server.handle` route's `_auth`
   option through `RouteSubscriber::alterRoutes()`, so cookie-only core
   accepts Bearer tokens when the submodule is installed.
5. Publishes scope metadata on the `simple_oauth_21` RFC 9728 endpoint
   via `ResourceMetadataSubscriber`, aggregating scopes from every
   enabled `McpToolConfig` through
   `OAuthScopeDiscoveryService::getScopesSupported()`.

Disabling the submodule leaves third-party settings on tool configs
intact but dormant; nothing reads them. Re-enabling restores the
previous policy without reconfiguration.

## Writing a custom subscriber

Any site-specific policy — role checks, allowlists, API-key headers,
alternate token schemes — belongs in a subscriber on the SDK request
event. No core changes required.

Minimal example: deny any tool call that is not accompanied by a
`X-Api-Key` header carrying the site-configured key.

```php
declare(strict_types=1);

namespace Drupal\my_module\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Mcp\Event\RequestEvent;
use Mcp\Schema\Request\CallToolRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class ApiKeyAuthSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly RequestStack $requestStack,
  ) {}

  public static function getSubscribedEvents(): array {
    return [RequestEvent::class => 'onRequest'];
  }

  public function onRequest(RequestEvent $event): void {
    if (!$event->getRequest() instanceof CallToolRequest) {
      return;
    }

    $http_request = $this->requestStack->getCurrentRequest();
    $expected = $this->configFactory
      ->get('my_module.settings')
      ->get('api_key');
    $provided = $http_request?->headers->get('X-Api-Key', '') ?? '';

    if ($provided === '') {
      throw new McpAuthorizationDeniedException('authentication_required', 401);
    }
    if (!hash_equals((string) $expected, $provided)) {
      throw new McpAuthorizationDeniedException('invalid_api_key', 403);
    }
  }

}
```

Register it as an `event_subscriber`-tagged service in your module's
`services.yml`. The first subscriber to throw wins; the SDK aborts
dispatch immediately and the controller handles the rest.

## Appending auth providers to `/_mcp`

Core's `mcp_server.handle` route ships with `_auth: ['cookie']`. A
`RouteSubscriber` in your module can augment that list with additional
providers:

```php
declare(strict_types=1);

namespace Drupal\my_module\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

final class RouteSubscriber extends RouteSubscriberBase {

  protected function alterRoutes(RouteCollection $collection): void {
    $route = $collection->get('mcp_server.handle');
    if ($route === NULL) {
      return;
    }
    $auth = $route->getOption('_auth') ?? [];
    if (!in_array('my_auth_provider', $auth, TRUE)) {
      $auth[] = 'my_auth_provider';
      $route->setOption('_auth', $auth);
    }
  }

}
```

`mcp_server_oauth`'s own `RouteSubscriber` follows this pattern to add
`oauth2`.

## Reference docs

- [tool-authentication.md](tool-authentication.md) — Per-tool auth modes,
  third-party settings schema, and form surface.
- [error-handling.md](error-handling.md) — How auth failures travel from
  exception to HTTP 401/403.
- [metadata-discovery.md](metadata-discovery.md) — RFC 9728 scope
  publication and cache invalidation.
