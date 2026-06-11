---
id: 31
summary: "Extract OAuth2 scope validation, RFC 9728 metadata, and the three OAuth event subscribers from mcp_server core into an opt-in bundled `mcp_server_oauth` submodule that subscribes to the core McpAuthorizeCallEvent."
created: 2026-04-15
---

# Plan: Extract `mcp_server_oauth` Submodule (Modularization Milestone Phase 4)

## Original Work Order

> for the implementation of milestone @.ai/task-manager/scratch/milestone-modularization/04* while keeping the big picture in mind @.ai/task-manager/scratch/milestone-modularization/00*
>
> Use plan ID 31, do not bother calculating it.

## Executive Summary

This plan implements phase 4 of the `mcp_server` modularization milestone (see
`scratch/milestone-modularization/00-overview.md`). It turns OAuth2
authentication from a baked-in core feature into an opt-in bundled submodule at
`modules/mcp_server_oauth/`. The submodule subscribes to
`McpAuthorizeCallEvent` (introduced in phase 1) to enforce scope-based
authorization, relocates the RFC 9728 Protected Resource Metadata enrichment,
and — when `mcp_server_tool_bridge` is also enabled — adds an
`authentication_mode` + `scopes` configuration UI to `McpToolConfig` via a form
alter, persisting values as third-party settings under the `mcp_server_oauth`
namespace.

This approach mirrors the `views` / `views_ui` precedent: the protocol core
stays auth-agnostic and dispatches an event; authentication policy lives in a
separately-enabled module. After this phase, a site that wants OAuth installs
`mcp_server_oauth`, a site that wants a different scheme (API keys, mTLS)
writes its own subscriber for `McpAuthorizeCallEvent`, and a site that wants no
auth simply enables `mcp_server` alone and relies on cookie auth + Drupal
permissions.

Because the module is unreleased (see `AGENTS.md`), no backwards-compatibility
shim is introduced. Consumers opt into the new layout wholesale.

## Context

### Current State vs Target State

| Aspect | Current State | Target State | Why? |
| --- | --- | --- | --- |
| `src/Service/OAuthScopeValidator.php` | Core service | `modules/mcp_server_oauth/src/Service/OAuthScopeValidator.php` | OAuth-specific; must follow its consumer. |
| `src/Service/OAuthScopeDiscoveryService.php` | Core service | `modules/mcp_server_oauth/src/Service/OAuthScopeDiscoveryService.php` | OAuth-specific; only needed for scope aggregation. |
| `src/Service/ScopeValidationResult.php` | Core DTO | Moves with the validator | Result type tied to validator. |
| `src/EventSubscriber/AuthenticationErrorSubscriber.php` | Core | `mcp_server_oauth` | Handles `simple_oauth` exceptions exclusively. |
| `src/EventSubscriber/ResourceMetadataSubscriber.php` | Core | `mcp_server_oauth` | RFC 9728 enrichment only meaningful under OAuth. |
| `src/EventSubscriber/MetadataCacheSubscriber.php` | Core | `mcp_server_oauth` | Pairs with ResourceMetadataSubscriber. |
| `src/Exception/AuthenticationRequiredException.php`, `InsufficientScopeException.php` | Core | `mcp_server_oauth` | Thrown only by OAuth flow. |
| `src/ClientGatewayAwareInterface.php` | Core | `mcp_server_oauth` | Used only by the OAuth flow; carries the traits/consumers with it. |
| Per-tool OAuth config (`authentication_mode`, `scopes`) | First-class fields on `McpToolConfig` (removed in phase 3) | Third-party settings on `McpToolConfig` persisted by form alter in `mcp_server_oauth` | Keeps tool bridge OAuth-unaware; reversible by disabling the module. |
| `/_mcp` route `_auth` option | `['cookie', 'oauth2']` hardcoded in core | Core lists `['cookie']`; `mcp_server_oauth` adds `oauth2` via `RouteSubscriber::alterRoutes()` | Auth provider list is owned by the module providing the auth. |
| Authorization flow | `McpBridgeService::executeTool()` calls `OAuthScopeValidator` directly | `CustomCallToolHandler` (phase 1) dispatches `McpAuthorizeCallEvent`; `mcp_server_oauth` subscriber reads third-party settings and validates token scopes | Decouples core from OAuth; enables pluggable auth. |
| `simple_oauth` / `simple_oauth_21` composer dep | Core (removed in phase 1) | `modules/mcp_server_oauth/composer.json` | Dependencies follow the code that requires them. |
| `simple_oauth:simple_oauth` / `simple_oauth_21:simple_oauth_21` in `info.yml` | Core (removed in phase 1) | `modules/mcp_server_oauth/mcp_server_oauth.info.yml` | Same. |
| OAuth service definitions in `mcp_server.services.yml` | Core | `modules/mcp_server_oauth/mcp_server_oauth.services.yml` | Services follow the code. |
| Third-party settings schema | N/A | `modules/mcp_server_oauth/config/schema/mcp_server_oauth.schema.yml` defines `mcp_tool_config.mcp_server_oauth` mapping | Required by Drupal config system for third-party settings. |

### Background

- The milestone overview (`scratch/milestone-modularization/00-overview.md`)
  establishes the pattern: core is auth-agnostic and dispatches
  `McpAuthorizeCallEvent`; auth modules subscribe and deny on policy violation.
- Phase 1 (core API cleanup) is a prerequisite. It introduces
  `McpAuthorizeCallEvent`, removes OAuth-specific exception handling from
  `McpBridgeService`, and drops `simple_oauth*` from `composer.json` and
  `info.yml`. This plan **assumes** phase 1 has shipped. If phase 1 has not
  shipped, the implementing agent must complete phase 1's deliverables before
  proceeding with phase 4 work.
- Phase 3 (tool-bridge extraction) is a prerequisite for the form-alter step
  only. The OAuth services, subscribers, and route alter can be extracted
  before phase 3, but the `McpToolConfig` form alter and third-party settings
  exporter require `McpToolConfig` to already live in
  `Drupal\mcp_server_tool_bridge\Entity`.
- The MCP module is unreleased and explicitly permits breaking changes
  (`AGENTS.md`: "Do not add any backwards compatibility layers, or migrations,
  in any of your solutions."). No legacy config migration path is needed.
- `simple_oauth_21` (e0ipso/simple_oauth_21) ships the base
  `/.well-known/oauth-protected-resource` route. The current
  `ResourceMetadataSubscriber` enriches the response with aggregated MCP tool
  scopes. That behavior is preserved; only the hosting module changes.
- Current OAuth source files confirmed present in core today:
  `src/Service/OAuthScopeValidator.php`, `src/Service/OAuthScopeDiscoveryService.php`,
  `src/Service/ScopeValidationResult.php`,
  `src/EventSubscriber/AuthenticationErrorSubscriber.php`,
  `src/EventSubscriber/ResourceMetadataSubscriber.php`,
  `src/EventSubscriber/MetadataCacheSubscriber.php`,
  `src/Exception/AuthenticationRequiredException.php`,
  `src/Exception/InsufficientScopeException.php`,
  `src/ClientGatewayAwareInterface.php`.

## Architectural Approach

### Overall Flow

```mermaid
sequenceDiagram
  autonumber
  participant Client
  participant Sym as Symfony Kernel
  participant RS as mcp_server_oauth<br/>RouteSubscriber
  participant Ctrl as McpServerController
  participant Hand as CustomCallToolHandler
  participant Evt as McpAuthorizeCallEvent
  participant Sub as McpAuthorizeOAuthSubscriber
  participant Val as OAuthScopeValidator

  Note over RS: alterRoutes() adds<br/>'oauth2' to /_mcp _auth
  Client->>Sym: POST /_mcp (Bearer token)
  Sym->>Sym: cookie + oauth2 auth provider<br/>resolves to AccountInterface
  Sym->>Ctrl: request
  Ctrl->>Hand: tool call (by name)
  Hand->>Evt: dispatch(descriptor, account, request)
  Evt->>Sub: onAuthorize()
  Sub->>Sub: read third-party settings<br/>from $descriptor->configEntity
  alt authentication_mode = required
    Sub->>Val: validate(request, scopes)
    Val-->>Sub: ScopeValidationResult
    alt missing scope
      Sub->>Evt: deny('insufficient_scope', 403)
    end
  end
  Evt-->>Hand: isDenied() ?
  alt denied
    Hand->>Ctrl: throw McpAuthorizationDeniedException
    Ctrl-->>Client: 401 or 403 (per denial reason)
  else allowed
    Hand-->>Client: tool result
  end
```

```mermaid
graph TB
  subgraph core["mcp_server (core, post phase 1)"]
    EVT[McpAuthorizeCallEvent]
    HAND[CustomCallToolHandler]
    ROUTE[/_mcp route<br/>_auth: [cookie]/]
    EXCPT[McpAuthorizationDeniedException]
  end

  subgraph oauth["mcp_server_oauth (this plan)"]
    SUB[McpAuthorizeOAuthSubscriber]
    RSUB[RouteSubscriber<br/>adds oauth2]
    AES[AuthenticationErrorSubscriber]
    RMS[ResourceMetadataSubscriber]
    MCS[MetadataCacheSubscriber]
    VAL[OAuthScopeValidator]
    DISC[OAuthScopeDiscoveryService]
    FORM[hook_form_alter +<br/>entity_builder]
    SCHEMA[mcp_tool_config.mcp_server_oauth<br/>schema]
  end

  subgraph bridge["mcp_server_tool_bridge (phase 3)"]
    CFG[McpToolConfig entity]
  end

  SUB --> EVT
  RSUB --> ROUTE
  SUB --> VAL
  SUB --> CFG
  FORM --> CFG
  FORM -. writes third-party settings .-> CFG
  RMS --> DISC
  oauth -. depends on .-> core
  oauth -. soft-depends on .-> bridge
```

### Stage 1 — Submodule Scaffold

**Objective**: Establish `modules/mcp_server_oauth/` as a discoverable bundled
submodule with correct dependency declarations.

- Create `modules/mcp_server_oauth/mcp_server_oauth.info.yml` declaring
  dependencies on `mcp_server:mcp_server`, `simple_oauth:simple_oauth`, and
  `simple_oauth_21:simple_oauth_21`. No dependency on
  `mcp_server_tool_bridge` — the form alter is conditional (only fires if the
  tool-config form class exists), keeping OAuth usable without the tool bridge.
- Create `modules/mcp_server_oauth/composer.json` declaring
  `drupal/simple_oauth` and `e0ipso/simple_oauth_21` requirements.
- Create `modules/mcp_server_oauth/mcp_server_oauth.module` for form alters +
  entity builder callbacks (thin procedural shim that delegates to a service
  or static class).
- Create `modules/mcp_server_oauth/config/schema/mcp_server_oauth.schema.yml`
  with the `mcp_tool_config.mcp_server_oauth` third-party settings mapping
  (`authentication_mode: string`, `scopes: sequence of string`).

### Stage 2 — Relocate OAuth Services, Exceptions, and Subscribers

**Objective**: Move all OAuth-specific classes out of core into the submodule,
re-namespacing under `Drupal\mcp_server_oauth\*`.

Classes to relocate, preserving behavior and class names, only changing
namespace:

- `src/Service/OAuthScopeValidator.php` → `modules/mcp_server_oauth/src/Service/OAuthScopeValidator.php`
- `src/Service/OAuthScopeDiscoveryService.php` → `modules/mcp_server_oauth/src/Service/OAuthScopeDiscoveryService.php`
- `src/Service/ScopeValidationResult.php` → `modules/mcp_server_oauth/src/Service/ScopeValidationResult.php`
- `src/EventSubscriber/AuthenticationErrorSubscriber.php` → `modules/mcp_server_oauth/src/EventSubscriber/AuthenticationErrorSubscriber.php`
- `src/EventSubscriber/ResourceMetadataSubscriber.php` → `modules/mcp_server_oauth/src/EventSubscriber/ResourceMetadataSubscriber.php`
- `src/EventSubscriber/MetadataCacheSubscriber.php` → `modules/mcp_server_oauth/src/EventSubscriber/MetadataCacheSubscriber.php`
- `src/Exception/AuthenticationRequiredException.php` → `modules/mcp_server_oauth/src/Exception/AuthenticationRequiredException.php`
- `src/Exception/InsufficientScopeException.php` → `modules/mcp_server_oauth/src/Exception/InsufficientScopeException.php`
- `src/ClientGatewayAwareInterface.php` → `modules/mcp_server_oauth/src/ClientGatewayAwareInterface.php` (plus any trait or consumer that references it).

Move the corresponding service definitions from `mcp_server.services.yml` to
`mcp_server_oauth.services.yml`:
`mcp_server.oauth_scope_validator`, `mcp_server.oauth_scope_discovery`,
`mcp_server.authentication_error_subscriber`,
`mcp_server.resource_metadata_subscriber`,
`mcp_server.metadata_cache_subscriber`. The service IDs are renamed to the
`mcp_server_oauth.*` prefix to signal ownership.

### Stage 3 — Authorization Subscriber for `McpAuthorizeCallEvent`

**Objective**: Replace direct validator invocation in `McpBridgeService` with
an event subscriber that enforces policy only when the OAuth module is
enabled.

Create `modules/mcp_server_oauth/src/EventSubscriber/McpAuthorizeOAuthSubscriber.php`.
The subscriber:

- Implements `EventSubscriberInterface` and subscribes to
  `McpAuthorizeCallEvent` (emitted by core post phase 1).
- On event:
  - If `$event->operation->configEntity` is `null`, return (no per-operation
    policy → nothing for the OAuth module to enforce).
  - Read the target entity's third-party settings under the
    `mcp_server_oauth` namespace.
  - If `authentication_mode !== 'required'`, return.
  - Otherwise call `OAuthScopeValidator::validate($event->request, $scopes)`.
  - On failure, call `$event->deny($reason, 401|403)` where status 401 signals
    missing credentials and 403 signals insufficient scope.

The `deny()` state is final (per phase 1's event contract). Other subscribers
may still inspect but cannot un-deny.

### Stage 4 — Route Subscriber for `_auth` Option

**Objective**: Re-introduce the `oauth2` authentication provider on `/_mcp`
only when `mcp_server_oauth` is enabled.

Create `modules/mcp_server_oauth/src/Routing/RouteSubscriber.php` extending
`Drupal\Core\Routing\RouteSubscriberBase`. `alterRoutes()` fetches the
`mcp_server.handle` route and, if present, appends `'oauth2'` to its `_auth`
option (deduplicated). Core post-phase-1 ships with
`_auth: ['cookie']`; the subscriber augments to `_auth: ['cookie', 'oauth2']`
when enabled. Tag the service with `event_subscriber` in
`mcp_server_oauth.services.yml`.

### Stage 5 — `McpToolConfig` Form Alter + Entity Builder

**Objective**: Re-surface the per-tool `authentication_mode` and `scopes`
controls that existed pre-phase-3 as an OAuth-module-contributed form section,
persisting them as third-party settings on the tool config entity.

In `mcp_server_oauth.module`:

- `hook_form_mcp_tool_config_add_form_alter()` delegates to the edit variant.
- `hook_form_mcp_tool_config_edit_form_alter()`:
  - Guard: if the form object's entity is not an instance of the tool-bridge
    `McpToolConfig` class (e.g., the tool bridge is absent), return without
    altering. This keeps the OAuth module safe to enable on its own.
  - Add a details group `oauth` with `#tree => TRUE` containing:
    - `authentication_mode` (select: `disabled` | `required`).
    - `scopes` (multi-select populated from
      `OAuthScopeDiscoveryService::getAvailableScopes()`), visible via
      `#states` only when `authentication_mode === 'required'`.
  - Default values from `$entity->getThirdPartySettings('mcp_server_oauth')`.
  - Register an entity builder callback.
- Entity builder reads submitted `oauth.*` values and writes them via
  `$entity->setThirdPartySetting('mcp_server_oauth', ...)`.

The schema file declared in stage 1 (`mcp_tool_config.mcp_server_oauth`)
ensures Drupal validates and exports the third-party settings correctly.

### Stage 6 — RFC 9728 Metadata Behavior

**Objective**: Preserve today's RFC 9728 enrichment without altering public
contract.

The relocated `ResourceMetadataSubscriber` continues to enrich the
`simple_oauth_21`-served Protected Resource Metadata response with aggregated
MCP tool scopes via `OAuthScopeDiscoveryService`. `MetadataCacheSubscriber`
continues to add MCP-specific cache tags. No behavioral changes — only the
hosting module and namespace change. Sites running `simple_oauth_21` without
`mcp_server_oauth` still serve the base RFC 9728 document (no MCP enrichment).

### Stage 7 — Test Coverage

**Objective**: Provide module-specific coverage for the new integration
boundary without retesting the framework.

Per `AGENTS.md` testing rules (one Functional test per module, one test
method, helper methods for scenarios), the submodule ships:

- **One Functional test class** under
  `modules/mcp_server_oauth/tests/src/Functional/` covering, via helper
  methods invoked from a single `test*()` method:
  - Creating an `McpToolConfig` with third-party settings
    (`authentication_mode: required`, one scope).
  - Calling the tool over `/_mcp` with a token missing the scope → asserts
    403 response and `insufficient_scope` reason marker.
  - Calling with a token carrying the scope → asserts 200.
  - Disabling `mcp_server_oauth` and calling the same tool unauthenticated
    (with cookie session) → asserts success (the subscriber no longer runs).
  - Exporting config without `mcp_server_oauth` enabled and asserting no
    `third_party_settings.mcp_server_oauth` key appears.
- **Unit test** for `OAuthScopeValidator` relocated from core to the
  submodule's `tests/src/Unit/` directory unchanged (only namespace).

Tests specific to module-written behavior only; Drupal's config save/load,
Symfony auth plumbing, and the `simple_oauth` token issuance flow are not
retested.

### Stage 8 — Documentation Updates

**Objective**: Reflect the new layout in agent-facing and user-facing docs.

- `references/auth/index.md`: finalize the phase 1 rewrite. Document the
  event-driven auth model, the `mcp_server_oauth` namespace for third-party
  settings, and how to author a custom `McpAuthorizeCallEvent` subscriber.
- `modules/mcp_server_oauth/README.md`: quick-start for enabling OAuth scopes
  on a Tool API tool (enable module, edit tool config, pick mode/scopes).
- Root `README.md`: add a line to the modules section describing
  `mcp_server_oauth` as opt-in.
- Root `AGENTS.md` already removed the `simple_oauth*` from core deps in phase
  1; confirm no stale references remain.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Phase 1 prerequisite not yet landed**: The plan relies on the existence of
  `McpAuthorizeCallEvent`, `McpAuthorizationDeniedException`, a core `/_mcp`
  route listing only `['cookie']`, and removal of `simple_oauth*` from core
  composer/info.
    - **Mitigation**: The implementing agent must verify phase 1 deliverables
      (grep for `McpAuthorizeCallEvent`, check `/_mcp` route, check
      `composer.json`/`info.yml`) before starting. If missing, halt and escalate
      — do not attempt to ship phase 4 without phase 1.

- **Phase 3 prerequisite for the form alter**: The form alter assumes
  `McpToolConfig` lives in `Drupal\mcp_server_tool_bridge\Entity`.
    - **Mitigation**: The guard in the form alter checks the entity class so
      the OAuth module is safe to enable alone. Tests cover the no-bridge case
      by only asserting the form section is absent.

- **Event ordering between Symfony auth failure and MCP authorization**:
  `AuthenticationErrorSubscriber` acts on `KernelEvents::EXCEPTION` (token
  parse failures), while `McpAuthorizeOAuthSubscriber` acts on
  `McpAuthorizeCallEvent` (post-auth scope enforcement). The phases must not
  interfere.
    - **Mitigation**: The two subscribers listen to distinct events. Documented
      in the subscriber PHPDoc to prevent future regressions.

- **Third-party settings orphaning**: Disabling `mcp_server_oauth` with
  existing `third_party_settings.mcp_server_oauth` entries on `McpToolConfig`
  leaves the settings in exported YAML.
    - **Mitigation**: Third-party settings are namespaced; no other module
      reads them. When OAuth re-enables, settings reapply. Documented in the
      `mcp_server_oauth/README.md`.

- **`McpBridgeService` removal boundary**: Phase 1 removes the bridge
  service's direct call to `OAuthScopeValidator`. This plan must not
  re-introduce any coupling from bridge or factory to OAuth services.
    - **Mitigation**: After moving code, run
      `grep -r "mcp_server_oauth\|OAuthScope" web/modules/contrib/mcp_server/src/`
      and confirm zero matches outside the submodule.

</details>

<details>
<summary>Integration Risks</summary>

- **RFC 9728 endpoint discoverability changes**: Clients that expect
  `/.well-known/oauth-protected-resource` to always enumerate MCP scopes may
  see an unenriched response on sites without `mcp_server_oauth`.
    - **Mitigation**: The base RFC 9728 document is still served by
      `simple_oauth_21`; only the MCP scope enrichment is conditional.
      Documented in the submodule README and `references/auth/index.md`.

- **Cookie-only sites lose per-tool scope gating**: After phase 4 on a site
  that disables `mcp_server_oauth`, tools previously gated by
  `authentication_mode: required` become accessible under cookie auth subject
  only to Drupal permissions.
    - **Mitigation**: This is explicit and intentional. Documented in the
      submodule README. Custom subscribers may re-introduce gating.

- **Test isolation across submodules**: Functional tests must enable only the
  modules under test, not leak `mcp_server_oauth` into phases 2/3/5 fixtures.
    - **Mitigation**: Each submodule ships its own test fixture and the
      functional test declares its `protected static $modules` explicitly.

</details>

## Success Criteria

### Primary Success Criteria

1. `modules/mcp_server_oauth/` exists with valid `info.yml` + `composer.json`,
   a `services.yml`, a `module` file, and a `config/schema/` file; `drush en
   mcp_server_oauth` succeeds on a site with `mcp_server` already enabled.
2. Core `src/` contains no `OAuth*` classes, no `simple_oauth` imports, and
   no `AuthenticationErrorSubscriber` / `ResourceMetadataSubscriber` /
   `MetadataCacheSubscriber`. `grep -r "simple_oauth" web/modules/contrib/mcp_server/src/`
   returns zero matches.
3. Third-party settings schema `mcp_tool_config.mcp_server_oauth` exists and
   validates (via `drush config:inspector` or equivalent) for the two keys
   `authentication_mode` and `scopes`.
4. With `mcp_server + mcp_server_tool_bridge` enabled but not
   `mcp_server_oauth`: creating an `McpToolConfig` exports YAML with no
   `third_party_settings.mcp_server_oauth` key; tool calls authenticate via
   cookie only.
5. With `mcp_server_oauth` additionally enabled: the `McpToolConfig` form
   shows the OAuth details section; saving writes third-party settings
   correctly; a tool call with a token missing the required scope returns
   403 / `insufficient_scope`; with the scope, returns 200.
6. Disabling `mcp_server_oauth` while a tool has third-party settings
   `authentication_mode: required`: tool call now succeeds under cookie auth
   (subscriber absent; settings dormant).
7. The `/_mcp` route `_auth` option is `['cookie']` without
   `mcp_server_oauth` and `['cookie', 'oauth2']` (order-insensitive) with it
   enabled, verifiable via `drush route:list` or reflection.
8. The submodule's single Functional test passes:
   `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`.
9. Lint and static analysis pass for the submodule tree:
   `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_oauth/`
   and
   `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_oauth/`.

## Self Validation

Execute each step after implementation and capture the observation:

1. **Module lifecycle**: Run `cd /var/www/html && vendor/bin/drush en -y
   mcp_server mcp_server_tool_bridge` (without OAuth), create an
   `McpToolConfig` via the admin UI, then
   `vendor/bin/drush config:export --destination=/tmp/cfg-no-oauth`; grep the
   exported YAML for `mcp_server_oauth` → expect zero hits.
2. **OAuth enable**: `vendor/bin/drush en -y mcp_server_oauth`. Re-edit the
   tool config in the UI; confirm the "OAuth2 Authorization" details element
   appears with the `authentication_mode` select and dependent `scopes`
   multi-select. Set mode to `required` and pick one scope. Save.
3. **Config export includes third-party settings**: Run `drush config:export`
   again to a fresh destination and grep for
   `third_party_settings:\s*\n\s*mcp_server_oauth:` in the tool config YAML →
   expect a match.
4. **Scope enforcement – deny**: Issue an authenticated MCP tool call via
   `curl -X POST http://<site>/_mcp` with an `Authorization: Bearer <token>`
   whose scopes do NOT include the required scope. Assert HTTP 403 and an
   MCP error body containing `insufficient_scope`.
5. **Scope enforcement – allow**: Repeat step 4 with a token carrying the
   required scope. Assert HTTP 200 and the tool's result payload.
6. **Disable OAuth**: `vendor/bin/drush pmu -y mcp_server_oauth`. Hit the same
   tool via cookie-authenticated session (`curl --cookie-jar`). Expect
   success; the third-party settings are dormant.
7. **Route inspection**: `vendor/bin/drush route:list | grep mcp_server.handle`
   (or `drush ev "print_r(\Drupal::service('router.route_provider')->getRouteByName('mcp_server.handle')->getOption('_auth'));"`)
   with and without `mcp_server_oauth` enabled. Expect `['cookie']` vs
   `['cookie', 'oauth2']`.
8. **No residual coupling**: Run
   `cd /var/www/html && grep -r "simple_oauth\|OAuthScope\|AuthenticationErrorSubscriber\|ResourceMetadataSubscriber\|MetadataCacheSubscriber" web/modules/contrib/mcp_server/src/`
   — expect zero matches.
9. **Composer closure**: Run
   `cd /var/www/html && composer why drupal/simple_oauth --no-dev` — expect no
   path from the core `mcp_server` package (only the submodule or external
   consumers may reference it).
10. **Tests + lint**:
    - `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
    - `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_oauth/`
    - `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_oauth/`

## Documentation

- **`references/auth/index.md`**: finalize the phase 1 rewrite with the
  complete event-driven model. Document `McpAuthorizeCallEvent`, the `deny()`
  finality contract, how `mcp_server_oauth` subscribes, and how to write a
  custom subscriber for alternative schemes (API keys, mTLS).
- **`modules/mcp_server_oauth/README.md`** (new): one-page quick start —
  install, enable module, edit a tool config to require scopes, example token
  request/response.
- **`README.md`** (root): extend the modules section to mention
  `mcp_server_oauth` as the opt-in OAuth2 scope-based authorization layer.
- **`AGENTS.md`** (root): confirm post-phase-1 dependency list still reflects
  no `simple_oauth*` in core; append a pointer to the finalized
  `references/auth/index.md`.
- **`mcp_server.info.yml`** and **`composer.json`**: confirmed clean of
  `simple_oauth*` (dropped in phase 1); this plan does not re-introduce them.

## Resource Requirements

### Development Skills

- Drupal 11 config entity internals, third-party settings API, config schema
  authoring.
- Symfony event dispatcher and route subscriber patterns.
- `simple_oauth` / `simple_oauth_21` resource server token introspection and
  scope handling.
- RFC 9728 Protected Resource Metadata semantics (for preserving the
  enrichment behavior).
- PHPUnit Functional testing in Drupal, including token-auth HTTP fixtures.

### Technical Infrastructure

- Local DDEV environment with `mcp_server` codebase checked out.
- PHPUnit, PHPCS (Drupal + DrupalPractice), PHPStan (already wired per
  `AGENTS.md`).
- `simple_oauth` + `simple_oauth_21` installable via composer (already present
  in the site's composer closure for tests).
- Drush for module enable/disable and config export during self-validation.

## Integration Strategy

This phase integrates cleanly with the modularization milestone:

- Sits strictly downstream of phase 1 (which introduces the event and removes
  OAuth from core). Does not block phase 2 (`mcp_server_ui`) or phase 5
  (`mcp_server_examples`) — they can ship before or after.
- Soft-depends on phase 3 (`mcp_server_tool_bridge`) for the form alter only.
  The OAuth subscriber, route alter, and RFC 9728 enrichment work even
  without the tool bridge; the per-tool OAuth form controls simply do not
  surface.
- Module is unreleased: no deprecation window, no config migration. Consumers
  adopting the new layout accept breakage.

## Notes

- The service ID prefix changes from `mcp_server.oauth_*` to
  `mcp_server_oauth.*` to signal ownership. Any external site overriding the
  old service IDs will break; acceptable given the pre-release status.
- `ClientGatewayAwareInterface` and any trait that implements it move with
  the OAuth module. If a non-OAuth consumer of the interface exists in core
  (to be verified by the implementing agent), the interface must instead
  stay in core or be split — escalate if found.
- The `oauth` form-alter details group uses `#tree => TRUE` plus an entity
  builder rather than directly binding to entity properties, because the
  entity has no first-class fields for these values (they live as
  third-party settings).
- Naming: `McpAuthorizeOAuthSubscriber` is chosen to distinguish from the
  relocated `AuthenticationErrorSubscriber` (which handles Symfony-level
  exceptions, not MCP-level authorization).

---

## Dependency Diagram

```mermaid
graph TD
    001[Task 01: Scaffold submodule] --> 002[Task 02: Relocate OAuth classes]
    002 --> 003[Task 03: Authorization + Route subscribers]
    002 --> 004[Task 04: Form alter + entity builder]
    003 --> 005[Task 05: Test coverage]
    004 --> 005
    003 --> 006[Task 06: Documentation updates]
    004 --> 006
```

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### ✅ Phase 1: Submodule Foundation
**Parallel Tasks:**
- ✔️ Task 01: Scaffold `mcp_server_oauth` submodule (info.yml, composer.json, module, schema, services.yml)

### ✅ Phase 2: Code Relocation
**Parallel Tasks:**
- ✔️ Task 02: Relocate OAuth classes and service definitions from core to submodule (depends on: 01)

### ✅ Phase 3: New Subscribers and Form Integration
**Parallel Tasks:**
- ✔️ Task 03: Create McpAuthorizeOAuthSubscriber and RouteSubscriber (depends on: 02)
- ✔️ Task 04: McpToolConfig form alter and entity builder for third-party settings (depends on: 02)

### ✅ Phase 4: Testing and Documentation
**Parallel Tasks:**
- ✔️ Task 05: Test coverage — Functional test + relocated unit test (depends on: 03, 04)
- ✔️ Task 06: Documentation updates (depends on: 03, 04)

### Post-phase Actions
- Verify no OAuth references remain in core: `grep -r "simple_oauth\|OAuthScope" web/modules/contrib/mcp_server/src/ | grep -v modules/`
- Run full lint + static analysis on both core and submodule.

### Execution Summary
- Total Phases: 4
- Total Tasks: 6

---

Plan Summary:
- Plan ID: 31
- Plan File: /var/www/html/web/modules/contrib/mcp_server/.ai/task-manager/plans/31--extract-mcp-server-oauth/plan-31--extract-mcp-server-oauth.md

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-16

### Results

Successfully extracted all OAuth2 surface area out of `mcp_server`
core into the opt-in `mcp_server_oauth` submodule. Core now depends
on neither `drupal/simple_oauth` nor `e0ipso/simple_oauth_21`:
`grep -r "simple_oauth\|OAuthScope" web/modules/contrib/mcp_server/src/`
returns zero hits.

Deliverables:
- Submodule scaffold: `info.yml`, `composer.json`,
  `services.yml`, `module` file, and config schema keyed under
  `mcp_server_tool_bridge.mcp_tool_config.*.third_party.mcp_server_oauth`.
- Relocated classes: `OAuthScopeValidator`, `ScopeValidationResult`,
  `OAuthScopeDiscoveryService` (rewritten to aggregate scopes from
  `McpToolConfig` third-party settings), `AuthenticationErrorSubscriber`,
  `ResourceMetadataSubscriber`, `MetadataCacheSubscriber`.
- New subscribers: `McpAuthorizeOAuthSubscriber` listens on
  `mcp_server.authorize_call` and denies calls 401 / 403 with the
  correct reason codes; `RouteSubscriber` appends `'oauth2'` to the
  `/_mcp` route's `_auth` option (dedup-safe).
- Form alter in `mcp_server_oauth.module` adds the **OAuth2
  Authorization** details element (mode + scope checklist) to the
  `McpToolConfig` add/edit forms and persists via an entity builder.
- Test coverage: one Kernel test for scope aggregation
  (`OAuthScopeDiscoveryServiceTest`) and one consolidated Functional
  test (`McpServerOAuthTest`) covering form-driven config save, route
  auth alteration, and per-call scope enforcement via the event.
- Documentation updates in `modules/mcp_server_oauth/README.md`,
  `references/auth/*.md`, root `README.md`, and `AGENTS.md`.

### Noteworthy Events

- **Subscriber never fired**: The first pass keyed
  `getSubscribedEvents()` on `McpAuthorizeCallEvent::class` (FQCN).
  Core dispatches with `McpAuthorizeCallEvent::EVENT_NAME`
  (`'mcp_server.authorize_call'`), which Symfony's dispatcher treats
  as a distinct listener key. The functional test caught this in the
  integration leg; fixed by switching to the string constant.
- **Config schema rejected on save**: The schema key
  `mcp_tool_config.third_party.mcp_server_oauth` does not match the
  strict Drupal convention, so every form save failed validation.
  Fixed by re-keying to
  `mcp_server_tool_bridge.mcp_tool_config.*.third_party.mcp_server_oauth`.
- **MCP SDK swallows auth exceptions (upstream, not fixed)**: The
  SDK's `Protocol::handleRequest()` catches `\Throwable` and wraps
  every error as a JSON-RPC response, which prevents
  `McpAuthorizationDeniedException` from reaching the controller for
  HTTP status translation. The shipped
  `AuthenticationErrorSubscriber` compensates by mapping JSON-RPC
  `-32001` responses back to HTTP 401 with the `WWW-Authenticate`
  header. Documented in references; follow-up upstream fix remains
  open.
- **Technical-writer subagent stalled twice**: Ran with zero tool
  calls on first two invocations. Fallback: did the docs work
  directly with Read/Edit/Write.

### Necessary follow-ups

- Open an upstream MCP SDK issue about `Protocol::handleRequest()`
  swallowing typed exceptions so authorization can translate to HTTP
  status directly without the JSON-RPC round-trip.
- Consider moving `mcp_server_oauth` to its own drupal.org project
  once the tool-bridge contract stabilises (parallels the tool_bridge
  extraction plan).
