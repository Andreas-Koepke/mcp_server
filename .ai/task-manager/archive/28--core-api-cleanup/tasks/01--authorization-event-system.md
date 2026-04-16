---
id: 1
group: "authorization-event"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Create Authorization Event System

## Objective
Create the `McpAuthorizeCallEvent`, `McpOperationDescriptor`, and `McpAuthorizationDeniedException` classes that form the pluggable authorization extension point for MCP operations.

## Skills Required
- drupal-backend: Symfony event dispatcher integration within Drupal
- php: Read-only DTOs, exception classes, PHP 8.3 patterns

## Acceptance Criteria
- [ ] `src/Event/McpAuthorizeCallEvent.php` exists and extends `Symfony\Contracts\EventDispatcher\Event`
- [ ] `src/Event/McpOperationDescriptor.php` exists as a read-only DTO
- [ ] `src/Exception/McpAuthorizationDeniedException.php` exists and extends `\RuntimeException`
- [ ] `McpAuthorizeCallEvent` carries `McpOperationDescriptor`, `AccountInterface`, and optional `ServerRequestInterface`
- [ ] `McpAuthorizeCallEvent::deny()` sets an immutable denial state (one-way switch)
- [ ] Event constants `EVENT_NAME`, `OPERATION_TYPE_TOOL`, `OPERATION_TYPE_RESOURCE`, `OPERATION_TYPE_PROMPT` are defined
- [ ] `McpAuthorizationDeniedException` carries an `int $httpStatus` (default 403)
- [ ] All files use `declare(strict_types=1)`, `final` classes, constructor property promotion with `readonly`
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes for the new files
- [ ] A unit test `tests/src/Unit/Event/McpAuthorizeCallEventTest.php` verifies: deny sets immutable state, second deny doesn't change reason/status, no "allow" API exists, isDenied() is one-way

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Symfony event dispatcher (`Symfony\Contracts\EventDispatcher\Event`)
- `Drupal\Core\Session\AccountInterface` for the account parameter
- `Psr\Http\Message\ServerRequestInterface` for the optional request parameter
- `Drupal\Core\Config\Entity\ConfigEntityInterface` for the optional config entity on the descriptor

## Input Dependencies
None — this is a foundational task with no prerequisites.

## Output Artifacts
- `src/Event/McpAuthorizeCallEvent.php`
- `src/Event/McpOperationDescriptor.php`
- `src/Exception/McpAuthorizationDeniedException.php`
- `tests/src/Unit/Event/McpAuthorizeCallEventTest.php`

These are consumed by tasks 5 (CustomCallToolHandler refactor), 7 (OAuthScopeEnforcementSubscriber), and 8 (test updates).

## Implementation Notes

<details>

### McpAuthorizeCallEvent (`src/Event/McpAuthorizeCallEvent.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Event;

use Drupal\Core\Session\AccountInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Contracts\EventDispatcher\Event;
```

- `final class McpAuthorizeCallEvent extends Event`
- Constants:
  - `EVENT_NAME = 'mcp_server.authorize_call'`
  - `OPERATION_TYPE_TOOL = 'tool'`
  - `OPERATION_TYPE_RESOURCE = 'resource'` (reserved)
  - `OPERATION_TYPE_PROMPT = 'prompt'` (reserved)
- Constructor: `__construct(public readonly McpOperationDescriptor $operation, public readonly AccountInterface $account, public readonly ?ServerRequestInterface $request = NULL)`
- Private properties: `bool $denied = FALSE`, `string $reason = ''`, `int $httpStatus = 403`
- `deny(string $reason, int $httpStatus = 403): void` — sets denial state only if not already denied. Once denied, subsequent calls are no-ops.
- `isDenied(): bool` — returns `$this->denied`
- `getReason(): string` — returns `$this->reason`
- `getHttpStatus(): int` — returns `$this->httpStatus`
- PHPDoc on `deny()` must state: "Denial is immutable. Once denied, subsequent calls are no-ops. There is no 'allow' API."

### McpOperationDescriptor (`src/Event/McpOperationDescriptor.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Event;

use Drupal\Core\Config\Entity\ConfigEntityInterface;
```

- `final readonly class McpOperationDescriptor`
- Constructor with public promotion: `string $type`, `string $name`, `string $pluginId`, `?ConfigEntityInterface $configEntity = NULL`
- No methods beyond the constructor — pure data carrier.

### McpAuthorizationDeniedException (`src/Exception/McpAuthorizationDeniedException.php`)

```php
declare(strict_types=1);

namespace Drupal\mcp_server\Exception;
```

- `final class McpAuthorizationDeniedException extends \RuntimeException`
- Constructor: `__construct(string $message, public readonly int $httpStatus = 403, ?\Throwable $previous = NULL)` calling `parent::__construct($message, 0, $previous)`

### Unit Test (`tests/src/Unit/Event/McpAuthorizeCallEventTest.php`)

- Extends `Drupal\Tests\UnitTestCase`
- Test method covers:
  1. Fresh event is not denied
  2. After `deny('reason', 403)`, `isDenied()` is TRUE, `getReason()` is 'reason', `getHttpStatus()` is 403
  3. Second `deny('other', 401)` does NOT change reason or status (still 'reason' and 403)
  4. No public `allow()` or `undeny()` method exists (use reflection or `method_exists`)
- Keep it as one test method with helper assertions to minimize test overhead per AGENTS.md.

</details>
