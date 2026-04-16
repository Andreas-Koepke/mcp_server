---
id: 2
group: "code-relocation"
dependencies:
  - 1
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Relocate OAuth Classes and Service Definitions

## Objective
Move all OAuth-specific PHP classes from `mcp_server` core into the `mcp_server_oauth` submodule, update their namespaces to `Drupal\mcp_server_oauth\*`, migrate service definitions, and remove all OAuth references from core.

## Skills Required
- drupal-backend: Drupal service container, services.yml authoring.
- php: Namespace refactoring, class relocation.

## Acceptance Criteria
- [ ] All 8 OAuth classes relocated to `modules/mcp_server_oauth/src/` with `Drupal\mcp_server_oauth` namespace.
- [ ] Original files deleted from `mcp_server/src/`.
- [ ] Service definitions moved from `mcp_server.services.yml` to `mcp_server_oauth.services.yml` with `mcp_server_oauth.*` prefix.
- [ ] `mcp_server.services.yml` no longer references any OAuth service and the `mcp_server.bridge` service no longer injects `mcp_server.oauth_scope_validator`.
- [ ] `grep -r "simple_oauth\|OAuthScope\|AuthenticationErrorSubscriber\|ResourceMetadataSubscriber\|MetadataCacheSubscriber\|InsufficientScopeException\|AuthenticationRequiredException" web/modules/contrib/mcp_server/src/` returns zero matches (excluding the `modules/` subdirectory).
- [ ] **IMPORTANT**: `ClientGatewayAwareInterface.php` and `Traits/McpToolSamplingTrait.php` remain in core — they are NOT OAuth-specific.
- [ ] PHPStan passes for the submodule: `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_oauth/`.
- [ ] Lint passes for both core and submodule.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- PHP 8.3+ with `declare(strict_types=1)` on all files.
- Service IDs renamed: `mcp_server.oauth_scope_validator` -> `mcp_server_oauth.scope_validator`, `mcp_server.oauth_scope_discovery` -> `mcp_server_oauth.scope_discovery`, `mcp_server.authentication_error_subscriber` -> `mcp_server_oauth.authentication_error_subscriber`, `mcp_server.resource_metadata_subscriber` -> `mcp_server_oauth.resource_metadata_subscriber`, `mcp_server.metadata_cache_subscriber` -> `mcp_server_oauth.metadata_cache_subscriber`.
- Service arguments must reference correct service IDs (some may use Drupal core services like `@entity_type.manager`, `@request_stack`, etc.).

## Input Dependencies
- Task 1: The submodule directory and `services.yml` file must exist.

## Output Artifacts
- 8 relocated PHP classes under `modules/mcp_server_oauth/src/`.
- Populated `mcp_server_oauth.services.yml`.
- Cleaned `mcp_server.services.yml` (no OAuth references).

## Implementation Notes

<details>
<summary>Detailed guidance</summary>

**Classes to relocate** (change namespace from `Drupal\mcp_server\*` to `Drupal\mcp_server_oauth\*`):

1. `src/Service/OAuthScopeValidator.php` -> `modules/mcp_server_oauth/src/Service/OAuthScopeValidator.php`
2. `src/Service/OAuthScopeDiscoveryService.php` -> `modules/mcp_server_oauth/src/Service/OAuthScopeDiscoveryService.php`
3. `src/Service/ScopeValidationResult.php` -> `modules/mcp_server_oauth/src/Service/ScopeValidationResult.php`
4. `src/EventSubscriber/AuthenticationErrorSubscriber.php` -> `modules/mcp_server_oauth/src/EventSubscriber/AuthenticationErrorSubscriber.php`
5. `src/EventSubscriber/ResourceMetadataSubscriber.php` -> `modules/mcp_server_oauth/src/EventSubscriber/ResourceMetadataSubscriber.php`
6. `src/EventSubscriber/MetadataCacheSubscriber.php` -> `modules/mcp_server_oauth/src/EventSubscriber/MetadataCacheSubscriber.php`
7. `src/Exception/AuthenticationRequiredException.php` -> `modules/mcp_server_oauth/src/Exception/AuthenticationRequiredException.php`
8. `src/Exception/InsufficientScopeException.php` -> `modules/mcp_server_oauth/src/Exception/InsufficientScopeException.php`

**DO NOT relocate** `ClientGatewayAwareInterface.php` or `Traits/McpToolSamplingTrait.php` — they are core MCP features (sampling), not OAuth-specific. The plan's notes section anticipates this: "If a non-OAuth consumer of the interface exists in core, the interface must instead stay in core."

**For each relocated class:**
- Update the `namespace` declaration.
- Update any `use` statements that reference other relocated classes (e.g., `ScopeValidationResult` used by `OAuthScopeValidator`).
- Keep class names, method signatures, and behavior identical.

**Service definitions to move from `mcp_server.services.yml` to `mcp_server_oauth.services.yml`:**

```yaml
services:
  mcp_server_oauth.scope_validator:
    class: Drupal\mcp_server_oauth\Service\OAuthScopeValidator
    arguments:
      - '@entity_type.manager'
      - '@request_stack'
      - '@psr7.http_message_factory'
      - '@simple_oauth.server.resource_server.factory'
      - '@psr7.http_foundation_factory'

  mcp_server_oauth.scope_discovery:
    class: Drupal\mcp_server_oauth\Service\OAuthScopeDiscoveryService
    arguments:
      - '@entity_type.manager'

  mcp_server_oauth.authentication_error_subscriber:
    class: Drupal\mcp_server_oauth\EventSubscriber\AuthenticationErrorSubscriber
    tags:
      - { name: event_subscriber }

  mcp_server_oauth.resource_metadata_subscriber:
    class: Drupal\mcp_server_oauth\EventSubscriber\ResourceMetadataSubscriber
    arguments:
      - '@mcp_server_oauth.scope_discovery'
    tags:
      - { name: event_subscriber }

  mcp_server_oauth.metadata_cache_subscriber:
    class: Drupal\mcp_server_oauth\EventSubscriber\MetadataCacheSubscriber
    tags:
      - { name: event_subscriber }
```

**Clean up `mcp_server.services.yml`:**
- Remove all 5 OAuth service definitions listed above.
- Remove the `@mcp_server.oauth_scope_validator` argument from `mcp_server.bridge` (McpBridgeService). Update `McpBridgeService.php` constructor accordingly — remove the `OAuthScopeValidator` parameter and any direct usage. (Phase 1 should have moved scope validation to the event, but verify and clean up any residual coupling.)

**Verification command:**
```bash
cd /var/www/html && grep -r "simple_oauth\|OAuthScope\|AuthenticationErrorSubscriber\|ResourceMetadataSubscriber\|MetadataCacheSubscriber\|InsufficientScopeException\|AuthenticationRequiredException" web/modules/contrib/mcp_server/src/ | grep -v "modules/"
```
Expect zero output.

</details>
