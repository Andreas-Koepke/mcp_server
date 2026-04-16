---
id: 3
group: "event-subscribers"
dependencies:
  - 2
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create McpAuthorizeOAuthSubscriber and RouteSubscriber

## Objective
Create two new event subscribers in the OAuth submodule: (1) `McpAuthorizeOAuthSubscriber` that enforces OAuth scope-based authorization via `McpAuthorizeCallEvent`, and (2) `RouteSubscriber` that appends the `oauth2` authentication provider to the `/_mcp` route.

## Skills Required
- drupal-backend: Symfony event subscribers, Drupal route alteration, McpAuthorizeCallEvent integration.

## Acceptance Criteria
- [ ] `modules/mcp_server_oauth/src/EventSubscriber/McpAuthorizeOAuthSubscriber.php` exists, subscribes to `McpAuthorizeCallEvent`, reads third-party settings from the config entity, and calls `OAuthScopeValidator` when `authentication_mode === 'required'`.
- [ ] On missing credentials, calls `$event->deny()` with 401 status.
- [ ] On insufficient scopes, calls `$event->deny()` with 403 status and `insufficient_scope` reason.
- [ ] If `authentication_mode !== 'required'` or config entity is `null`, returns without denying.
- [ ] `modules/mcp_server_oauth/src/Routing/RouteSubscriber.php` exists, extends `RouteSubscriberBase`, and appends `'oauth2'` to the `mcp_server.handle` route's `_auth` option.
- [ ] Both services are registered in `mcp_server_oauth.services.yml` with the `event_subscriber` tag.
- [ ] PHPStan and lint pass for the submodule.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `McpAuthorizeOAuthSubscriber` implements `EventSubscriberInterface`.
- `RouteSubscriber` extends `Drupal\Core\Routing\RouteSubscriberBase`.
- The authorization subscriber must handle the case where `$event->operation->configEntity` is `null` (return early).
- The route subscriber must deduplicate `_auth` values (don't add `oauth2` if already present).
- **Phase 1 prerequisite**: This task requires `McpAuthorizeCallEvent` to exist in core. If it does not exist, the implementing agent must verify phase 1 has been completed first (check `src/Event/McpAuthorizeCallEvent.php`). If missing, escalate — do not proceed.

## Input Dependencies
- Task 2: OAuth services (especially `OAuthScopeValidator`) must be in the submodule with correct service IDs.

## Output Artifacts
- `McpAuthorizeOAuthSubscriber.php` and `RouteSubscriber.php` in the submodule.
- Updated `mcp_server_oauth.services.yml` with both subscriber service definitions.

## Implementation Notes

<details>
<summary>Detailed guidance</summary>

### McpAuthorizeOAuthSubscriber

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\EventSubscriber;

use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server_oauth\Service\OAuthScopeValidator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class McpAuthorizeOAuthSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly OAuthScopeValidator $scopeValidator,
  ) {}

  public static function getSubscribedEvents(): array {
    return [
      McpAuthorizeCallEvent::class => 'onAuthorize',
    ];
  }

  public function onAuthorize(McpAuthorizeCallEvent $event): void {
    // No config entity means no per-operation policy to enforce.
    $config_entity = $event->operation->configEntity ?? NULL;
    if ($config_entity === NULL) {
      return;
    }

    // Read third-party settings from the mcp_server_oauth namespace.
    $auth_mode = $config_entity->getThirdPartySetting('mcp_server_oauth', 'authentication_mode', 'disabled');
    if ($auth_mode !== 'required') {
      return;
    }

    $scopes = $config_entity->getThirdPartySetting('mcp_server_oauth', 'scopes', []);

    // Validate the token scopes.
    $result = $this->scopeValidator->validate($event->request, $scopes);

    if (!$result->isValid()) {
      // Determine 401 (missing credentials) vs 403 (insufficient scope).
      $status = $result->isMissingCredentials() ? 401 : 403;
      $reason = $status === 403 ? 'insufficient_scope' : 'authentication_required';
      $event->deny($reason, $status);
    }
  }

}
```

**Note**: Adapt the above to match the actual `McpAuthorizeCallEvent` API (property names, `deny()` signature). Check `src/Event/McpAuthorizeCallEvent.php` for the exact contract.

### RouteSubscriber

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

final class RouteSubscriber extends RouteSubscriberBase {

  protected function alterRoutes(RouteCollection $collection): void {
    $route = $collection->get('mcp_server.handle');
    if ($route === NULL) {
      return;
    }
    $auth = $route->getOption('_auth') ?? [];
    if (!in_array('oauth2', $auth, TRUE)) {
      $auth[] = 'oauth2';
      $route->setOption('_auth', $auth);
    }
  }

}
```

### Service definitions to add to `mcp_server_oauth.services.yml`:

```yaml
  mcp_server_oauth.authorize_subscriber:
    class: Drupal\mcp_server_oauth\EventSubscriber\McpAuthorizeOAuthSubscriber
    arguments:
      - '@mcp_server_oauth.scope_validator'
    tags:
      - { name: event_subscriber }

  mcp_server_oauth.route_subscriber:
    class: Drupal\mcp_server_oauth\Routing\RouteSubscriber
    tags:
      - { name: event_subscriber }
```

### Verification:
- Check that `McpAuthorizeCallEvent` exists: `ls web/modules/contrib/mcp_server/src/Event/McpAuthorizeCallEvent.php`
- If it doesn't exist, phase 1 is incomplete — escalate.

</details>
