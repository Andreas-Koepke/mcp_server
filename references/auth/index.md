# Authentication & Authorization

How operations are authorized and how OAuth2 protects MCP tools.

## Event-based authorization

All per-call authorization flows through a single extension point: the
`McpAuthorizeCallEvent`. Before executing any tool, `CustomCallToolHandler`
dispatches this event. Subscribers inspect the operation and may deny it.

Core ships zero auth policy. Everything OAuth lives in the optional
`mcp_server_oauth` submodule. A site that wants a different scheme (API
keys, mTLS, role-based) writes its own subscriber for the same event.

### Key classes

| Class | Location | Purpose |
|-------|----------|---------|
| `McpAuthorizeCallEvent` | `src/Event/` (core) | Symfony event carrying operation, account, and PSR-7 request |
| `McpOperationDescriptor` | `src/Event/` (core) | Read-only DTO with operation metadata |
| `McpAuthorizationDeniedException` | `src/Exception/` (core) | Thrown by the handler after the event is denied; carries the HTTP status |
| `McpAuthorizeOAuthSubscriber` | `modules/mcp_server_oauth/src/EventSubscriber/` | OAuth2 scope enforcement |

### Event dispatch flow

```
CustomCallToolHandler::authorize()
  -> Builds McpOperationDescriptor from ToolRegistration
  -> Dispatches McpAuthorizeCallEvent (event name: mcp_server.authorize_call)
  -> If event->isDenied(): throws McpAuthorizationDeniedException($reason, $httpStatus)
    -> McpServerController translates to HTTP 401 or 403
```

### McpAuthorizeCallEvent API

Constructor:

```php
new McpAuthorizeCallEvent(
  McpOperationDescriptor $operation,
  AccountInterface $account,
  ?ServerRequestInterface $request = NULL,
);
```

All three parameters are exposed as `public readonly` properties.

Mutation is limited to a single method:

```php
$event->deny(string $reason, int $http_status = 403): void;
```

Denial is **immutable**: once denied, subsequent calls to `deny()` are
no-ops. There is no "allow" API; the default state is allowed. Inspector
methods `isDenied()`, `getReason()`, and `getHttpStatus()` let the
handler translate the decision into an HTTP response.

When subscribing, key on the event-name constant rather than the FQCN:

```php
public static function getSubscribedEvents(): array {
  return [McpAuthorizeCallEvent::EVENT_NAME => 'onAuthorize'];
}
```

`EVENT_NAME` resolves to `mcp_server.authorize_call`. Core dispatches with
that string, so FQCN keys won't match.

### McpOperationDescriptor fields

| Field | Type | Description |
|-------|------|-------------|
| `type` | `string` | Operation type (`tool`, `resource`, `prompt`) |
| `name` | `string` | The MCP-visible operation name |
| `pluginId` | `string` | The owning plugin ID |
| `configEntity` | `?ConfigEntityInterface` | Optional backing config entity |

`configEntity` is the hook subscribers use to read per-operation policy
(e.g. third-party settings). When `null`, there is no per-operation
entity to consult — subscribers typically return without denying.

## The `mcp_server_oauth` submodule

`mcp_server_oauth` wires OAuth2 scope enforcement into the event model.
When enabled it:

1. Subscribes to `McpAuthorizeCallEvent` via `McpAuthorizeOAuthSubscriber`.
2. Reads per-tool OAuth policy from third-party settings on
   `McpToolConfig` under the `mcp_server_oauth` namespace. Keys:
   `authentication_mode` (`disabled` | `required`) and `scopes`
   (list of scope strings).
3. When `authentication_mode === 'required'`, validates the incoming
   Bearer token's scopes via `OAuthScopeValidator`. Missing token → denies
   with HTTP 401 and reason `authentication_required`. Token present but
   missing required scopes → denies with HTTP 403 and reason
   `insufficient_scope`.
4. Appends `'oauth2'` to the `mcp_server.handle` route's `_auth` option
   through `RouteSubscriber::alterRoutes()`, so cookie-only core accepts
   Bearer tokens when the submodule is installed.
5. Publishes scope metadata on the `simple_oauth_21` RFC 9728 endpoint
   via `ResourceMetadataSubscriber`, aggregating scopes from every enabled
   `McpToolConfig` through `OAuthScopeDiscoveryService::getScopesSupported()`.

Disabling the submodule leaves third-party settings on tool configs
intact but dormant; nothing reads them. Re-enabling restores the previous
policy without reconfiguration.

## Writing a custom subscriber

Any site-specific policy — role checks, allowlists, API-key headers,
alternate token schemes — belongs in a subscriber. No core changes
required.

Minimal example: deny any operation that is not accompanied by a
`X-Api-Key` header carrying the site-configured key.

```php
declare(strict_types=1);

namespace Drupal\my_module\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ApiKeyAuthSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  public static function getSubscribedEvents(): array {
    return [McpAuthorizeCallEvent::EVENT_NAME => 'onAuthorize'];
  }

  public function onAuthorize(McpAuthorizeCallEvent $event): void {
    $request = $event->request;
    if ($request === NULL) {
      $event->deny('authentication_required', 401);
      return;
    }

    $expected = $this->configFactory->get('my_module.settings')->get('api_key');
    $provided = $request->getHeaderLine('X-Api-Key');

    if (!hash_equals((string) $expected, $provided)) {
      $event->deny('invalid_api_key', 403);
    }
  }

}
```

Register it as an `event_subscriber`-tagged service in your module's
`services.yml`. If multiple subscribers deny, the first denial wins
(immutability); later subscribers can still observe but not overturn.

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
