# Authentication & Authorization

How tool calls are authorized via the SDK request event.

## Per-call authorization via the SDK request event

Per-call authorization rides on the SDK's `Mcp\Event\RequestEvent`. The
SDK dispatches it for every JSON-RPC request, *before* any handler runs.
A subscriber that rejects a `CallToolRequest` simply throws
`Drupal\mcp_server\Exception\McpAuthorizationDeniedException`; the
controller catches it and converts it into HTTP 401 or 403.

Core ships zero auth policy. A site that wants a scheme (OAuth2, API
keys, mTLS, role-based) writes its own subscriber for the same SDK
event. OAuth2 scope enforcement is available as a separate companion
project that follows exactly this pattern.

### Key classes

| Class | Location | Purpose |
|-------|----------|---------|
| `Mcp\Event\RequestEvent` | `vendor/mcp/sdk` | SDK event fired before any handler runs |
| `McpAuthorizationDeniedException` | `src/Exception/` (core) | Thrown by a subscriber to deny a call; carries the HTTP status |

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

A subscriber that needs per-tool policy loads whatever backing
configuration it defines itself — core does not prescribe a storage
shape. A subscriber is free to short-circuit (allow) tools it does not
recognize.

## Writing a custom subscriber

Any site-specific policy — OAuth2, role checks, allowlists, API-key
headers, alternate token schemes — belongs in a subscriber on the SDK
request event. No core changes required.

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

The OAuth2 companion project's own `RouteSubscriber` follows this pattern
to add `oauth2`.

## Reference docs

- [error-handling.md](error-handling.md) — How auth failures travel from
  exception to HTTP 401/403.
