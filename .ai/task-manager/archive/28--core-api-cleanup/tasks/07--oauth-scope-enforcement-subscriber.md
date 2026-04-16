---
id: 7
group: "authorization-event"
dependencies: [1]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create Temporary OAuth Scope Enforcement Subscriber

## Objective
Create `OAuthScopeEnforcementSubscriber` that subscribes to `McpAuthorizeCallEvent` and enforces OAuth scope validation via `OAuthScopeValidator`. This is a temporary core subscriber that moves to `mcp_server_oauth` in phase 4.

## Skills Required
- drupal-backend: Symfony event subscribers, OAuth scope validation, Drupal service registration

## Acceptance Criteria
- [ ] `src/EventSubscriber/OAuthScopeEnforcementSubscriber.php` exists
- [ ] Subscribes to `McpAuthorizeCallEvent::EVENT_NAME`
- [ ] Reads `configEntity` from the event's operation descriptor (expects `McpToolConfig`)
- [ ] If the config entity declares scopes, validates against `OAuthScopeValidator`
- [ ] Calls `$event->deny()` with HTTP 403 on scope mismatch, HTTP 401 when no Bearer token present
- [ ] If config entity has no scopes or auth mode is `disabled`, subscriber is a no-op
- [ ] Service registered as `mcp_server.authorize.oauth_scope_subscriber` in `mcp_server.services.yml`
- [ ] Class-level PHPDoc annotates: "Temporary; moves to mcp_server_oauth in phase 4"
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `Drupal\mcp_server\Event\McpAuthorizeCallEvent` (from task 1)
- `Drupal\mcp_server\Service\OAuthScopeValidator` (existing service)
- `Drupal\mcp_server\Entity\McpToolConfig` for reading scopes and auth mode
- `Symfony\Component\EventDispatcher\EventSubscriberInterface`

## Input Dependencies
- Task 1: McpAuthorizeCallEvent and McpOperationDescriptor

## Output Artifacts
- `src/EventSubscriber/OAuthScopeEnforcementSubscriber.php` (new)
- `mcp_server.services.yml` (modified — add subscriber service)

Consumed by task 8 (tests) and task 9 (documentation).

## Implementation Notes

<details>

### Subscriber Implementation

```php
declare(strict_types=1);

namespace Drupal\mcp_server\EventSubscriber;

use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Service\OAuthScopeValidator;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
```

- `final class OAuthScopeEnforcementSubscriber implements EventSubscriberInterface`
- Class-level PHPDoc: `@internal Temporary core subscriber. Moves to mcp_server_oauth in phase 4.`
- Constructor: `__construct(private readonly OAuthScopeValidator $scopeValidator, private readonly LoggerInterface $logger)`

```php
public static function getSubscribedEvents(): array {
  return [
    McpAuthorizeCallEvent::EVENT_NAME => ['onAuthorizeCall', 0],
  ];
}
```

`onAuthorizeCall(McpAuthorizeCallEvent $event)`:
1. Get `$config_entity = $event->operation->configEntity`
2. If not an instance of `McpToolConfig`, return early (not a tool config, nothing to enforce)
3. Read the auth mode from the config entity. If auth mode is `disabled`, return early.
4. Read required scopes from the entity (e.g., `$config_entity->getScopes()`)
5. If no scopes defined and auth mode is not `required`, return early
6. Use `OAuthScopeValidator` to extract token scopes from the current request
7. If no Bearer token present and auth mode is `required`: `$event->deny('Authentication required', 401)`
8. If token present but scopes insufficient: `$event->deny('Insufficient OAuth scopes', 403)`

### Study OAuthScopeValidator

Read the existing `src/Service/OAuthScopeValidator.php` to understand:
- How it extracts token scopes (likely from the request's Authorization header)
- How it validates against required scopes
- What `ScopeValidationResult` returns

The current `McpBridgeService::executeMcpTool()` calls this validator — port that same logic into the subscriber.

### Also study McpToolConfig entity

Read `src/Entity/McpToolConfig.php` to understand:
- How scopes are stored (likely a field/property)
- How auth mode is stored (`required`/`optional`/`disabled`)
- What methods are available for reading these values

### Service Registration

Add to `mcp_server.services.yml`:
```yaml
  mcp_server.authorize.oauth_scope_subscriber:
    class: Drupal\mcp_server\EventSubscriber\OAuthScopeEnforcementSubscriber
    arguments:
      - '@mcp_server.oauth_scope_validator'
      - '@logger.channel.mcp_server'
    tags:
      - { name: event_subscriber }
```

</details>
