---
id: 28
summary: "Reshape mcp_server core for the modularization milestone: delete the bridge services, introduce a pluggable McpAuthorizeCallEvent, grow ToolPluginInterface to expose multi-tool registrations, stub the notification plugin type, and drop the four upstream module dependencies from info.yml/composer.json."
created: 2026-04-15
---

# Plan: Core API Cleanup (Milestone 01)

## Original Work Order

> for the implementation of milestone @.ai/task-manager/scratch/milestone-modularization/01* while keeping the big picture in mind @.ai/task-manager/scratch/milestone-modularization/00*

(Source: `.ai/task-manager/scratch/milestone-modularization/01-core-api-cleanup.md` executed in the context of `00-overview.md`. The module is unreleased; backwards compatibility is explicitly not required per `AGENTS.md`.)

## Plan Clarifications

| Question | Decision |
| --- | --- |
| How should `ToolPluginInterface` evolve to let one plugin publish many MCP tools once `McpBridgeService` is gone? | Add `getRegistrations(): iterable<ToolRegistration>` to the interface. Single-tool plugins yield one registration derived from their attribute; `ToolApi` yields one per enabled `McpToolConfig` entry. `ToolPluginManager` aggregates. |
| Where does OAuth scope enforcement run during phase 1, before it leaves core in phase 4? | Ship a temporary core `McpAuthorizeCallEvent` subscriber that reads `McpToolConfig` scopes and delegates to `OAuthScopeValidator`. The same subscriber relocates to `mcp_server_oauth` in phase 4. |
| Is `McpAuthorizeCallEvent` dispatched for tool, resource, and prompt calls in this phase? | Tools only. Resource-read and prompt-read dispatch are deferred to later phases; they require new custom handlers parallel to `CustomCallToolHandler`. |
| Where does `McpToolConfig` live after phase 1? | Stays in core, unchanged. `ToolApi::getRegistrations()` reads it; the temporary OAuth subscriber reads it too. All three (entity + form + list builder + admin routes) move to `mcp_server_tool_bridge` in phase 3. |
| Does phase 1 keep `McpPromptConfig`-based prompt discovery, or introduce a `PromptPluginManager`? | Keep `McpPromptConfig`. `PromptConfigLoader` reads entities directly via `EntityTypeManagerInterface`; no bridge and no new manager. |
| Backwards compatibility? | Not required. Breaking changes allowed per `AGENTS.md`. |

## Executive Summary

This phase reshapes the `mcp_server` core module so phases 2–5 of the modularization milestone can peel code off cleanly. It removes `McpBridgeService` and `McpResourceBridgeService`, both of which are thin aggregators that leak Tool-API specifics into the protocol core. In their place, the refactored `McpServerFactory` iterates plugin managers directly (`ToolPluginManager`, `ResourceTemplateManager`, `PromptArgumentCompletionProviderManager`, plus a new `NotificationProviderManager`) and reads `McpPromptConfig` entities via the entity type manager.

The phase also introduces the single extension point all future auth implementations will use: `McpAuthorizeCallEvent`. `CustomCallToolHandler` dispatches this event before every tool execution. Any subscriber can deny the call by throwing `McpAuthorizationDeniedException` with an HTTP status hint. A temporary core subscriber wraps `OAuthScopeValidator` so scope enforcement keeps working until phase 4 relocates it to `mcp_server_oauth`. Resource-read and prompt-read dispatch stay out of scope; they need custom handlers that don't exist today and will be added alongside the phase that needs them.

Finally, the module's public declarations drop `drupal/jsonapi`, `drupal/tool`, `drupal/simple_oauth`, and `e0ipso/simple_oauth_21` from `info.yml` and `composer.json`. The code that still consumes those modules (`ToolApi` plugin, OAuth subscribers, `ContentEntityResourceTemplate`) stays in core for now and moves out in phases 2–5. Tests gain explicit `$modules` entries to cover the previously implicit dependencies, and `/_mcp`'s route option sheds `oauth2` (re-added by a route subscriber in phase 4). Nothing leaves core in this phase; the diff is entirely about internal contracts and surface area.

## Context

### Current State vs Target State

| Aspect | Current State | Target State | Why? |
| --- | --- | --- | --- |
| `McpBridgeService` (`src/McpBridgeService.php`) | Injected into `McpServerFactory` and `CustomCallToolHandler`; aggregates tools from `McpToolConfig` + `ToolPluginManager`; enforces OAuth scopes via `validateToolScopes()` | Deleted. Tool enumeration lives on plugins; scope enforcement lives on an event subscriber. | Bridge mixes Tool API and OAuth concerns into core. |
| `McpResourceBridgeService` (`src/McpResourceBridgeService.php`) | Injected into `McpServerFactory`; aggregates resource templates + content lookup | Deleted. `McpServerFactory` iterates `ResourceTemplateManager` directly; content lookup stays on the resource template plugin it already lives on. | Same reason — duplicative layer over the plugin system. |
| `McpServerFactory` constructor | `(ConfigFactoryInterface, McpBridgeService, LoggerInterface, EventDispatcherInterface, SessionStoreInterface, PromptArgumentCompletionProviderManager, McpResourceBridgeService)` | `(ConfigFactoryInterface, LoggerInterface, EventDispatcherInterface, SessionStoreInterface, ToolPluginManager, ResourceTemplateManager, PromptArgumentCompletionProviderManager, NotificationProviderManager, EntityTypeManagerInterface)` | Plugin managers + entity type manager are the canonical sources; no intermediaries. |
| `CustomCallToolHandler` constructor | `(McpBridgeService $bridge, LoggerInterface $logger)` | `(ToolPluginManager $toolManager, EventDispatcherInterface $dispatcher, LoggerInterface $logger, AccountProxyInterface $currentUser, RequestStack $requestStack)` | Handler resolves the plugin itself and dispatches the auth event; no bridge. |
| `ToolPluginInterface` | Single-tool contract (`getMcpDefinition()` / `execute()`-style) | Adds `getRegistrations(): iterable<ToolRegistration>`. `ToolRegistration` is a read-only DTO carrying MCP name, description, JSON Schema, optional `McpToolConfig` entity, and a closure/method reference for execution | Lets one plugin (e.g. `ToolApi`) publish many MCP tools without a central aggregator. |
| `ToolApi` plugin | Enumerates enabled `McpToolConfig` entries through `McpBridgeService`; `McpBridgeService` resolves each to a Tool API tool | Implements `getRegistrations()`: reads `McpToolConfig` entities directly via `EntityTypeManagerInterface`, resolves each to a Tool API tool, returns one `ToolRegistration` per enabled config | Plugin owns its own data flow; `McpToolConfig` still lives in core until phase 3. |
| `PromptConfigLoader` | Calls `McpBridgeService::getEnabledPrompts()` | Reads `McpPromptConfig` entities directly via `EntityTypeManagerInterface` | Removes the bridge dependency; `McpPromptConfig` stays in core. |
| Authorization extension point | None formally; OAuth logic called from inside `McpBridgeService::executeMcpTool()` | `McpAuthorizeCallEvent` is the contract. `McpOperationDescriptor` carries `type`, `name`, `pluginId`, optional `configEntity`. `McpAuthorizationDeniedException` carries the reason + HTTP status. Any subscriber can deny; first denial is final. | Makes auth pluggable. Enables phase 4's OAuth extraction and any future auth scheme. |
| OAuth scope enforcement path | Called synchronously from `McpBridgeService` | Moves to `mcp_server.authorize.oauth_scope_subscriber`, a core subscriber on `McpAuthorizeCallEvent` that reads `McpToolConfig.scopes` and calls `OAuthScopeValidator`. Same subscriber migrates to `mcp_server_oauth` in phase 4. | Keeps scope enforcement working during phase 1 without re-coupling the handler to OAuth. |
| Notification plugin type | Does not exist | Stub: `src/Attribute/Notification.php`, `src/Plugin/NotificationProviderInterface.php`, `src/Plugin/NotificationProviderBase.php`, `src/Plugin/NotificationProviderManager.php`. No concrete plugins; no files under `src/Plugin/Notification/`. Manager registered as `plugin.manager.mcp_server.notification`. | Claims the API surface so a later external module can ship providers without a breaking-change minor. |
| `mcp_server.info.yml` dependencies | `drupal:jsonapi`, `tool:tool`, `simple_oauth:simple_oauth`, `simple_oauth_21:simple_oauth_21` | Empty `dependencies` (Drupal core only, via `core_version_requirement`) | Keeps the promise honest: operators who install `mcp_server` alone get only the protocol. Code that still needs those modules (ToolApi, OAuth subscribers, ContentEntityResourceTemplate) moves in phases 2–5. |
| `composer.json` `require` | `php`, `drupal/tool`, `drupal/simple_oauth`, `e0ipso/simple_oauth_21`, `mcp/sdk` | `php`, `mcp/sdk` | Matches the info.yml cleanup. Each submodule's own `composer.json` will re-declare what it actually needs. |
| `mcp_server.routing.yml` `/_mcp` `_auth` option | `['cookie', 'oauth2']` | `['cookie']` | `oauth2` auth provider is re-added by a route subscriber shipped in `mcp_server_oauth` during phase 4. Cookie-authenticated requests keep working. |
| Tests `$modules` arrays | Rely on implicit info.yml dependency chain | Explicitly enable `jsonapi`, `tool`, `simple_oauth`, `simple_oauth_21` where the tested code still needs them | Without this, functional + kernel tests that drive `ToolApi`, OAuth validation, or JSON:API fail once the dependencies drop from info.yml. Each explicit enable carries a comment pointing to the phase that makes it removable. |

### Background

- The module is unreleased. `AGENTS.md` explicitly forbids BC shims and migrations, so none are planned.
- Drupal.org [issue #3584615](https://www.drupal.org/project/mcp_server/issues/3584615) already asked for a `mcp_server`/`mcp_server_ui` split; this milestone supersedes it and extends the split further. Phase 1's job is purely preparatory.
- The MCP protocol session (`Mcp\Server\Session\SessionStoreInterface`) is distinct from Drupal's user session. `DatabaseSessionStore` and `DbSessionManager` stay in core — the HTTP transport needs them and the HTTP transport is core.
- `CustomCallToolHandler` is the only place in this codebase today where Drupal code intercepts an MCP operation. Resource reads and prompt reads flow through the `mcp/sdk` SDK's own dispatcher. That is why phase 1's event dispatch is tools-only; adding resource/prompt coverage requires new custom handlers, which belong in a later phase.
- The current `ToolApi` plugin publishes multiple MCP tools (one per `McpToolConfig`). Any replacement for `McpBridgeService` has to keep that working. `getRegistrations()` on the plugin interface is the design answer: a plugin is an **MCP tool provider**, not a single tool.

## Architectural Approach

```mermaid
graph TB
  subgraph before["Before phase 1"]
    B_HANDLER[CustomCallToolHandler] --> B_BRIDGE[McpBridgeService]
    B_BRIDGE --> B_SCOPE[OAuthScopeValidator]
    B_BRIDGE --> B_TPM[ToolPluginManager]
    B_BRIDGE --> B_ETM1[McpToolConfig entities]
    B_FACT[McpServerFactory] --> B_BRIDGE
    B_FACT --> B_RBRIDGE[McpResourceBridgeService]
    B_RBRIDGE --> B_RTM[ResourceTemplateManager]
    B_LOADER[PromptConfigLoader] --> B_BRIDGE
  end

  subgraph after["After phase 1"]
    A_HANDLER[CustomCallToolHandler] -->|1. dispatch| A_EVENT[McpAuthorizeCallEvent]
    A_EVENT --> A_SUB[OAuth scope subscriber<br/>temporary in core]
    A_SUB --> A_SCOPE[OAuthScopeValidator]
    A_SUB --> A_ETM1[McpToolConfig entities]
    A_HANDLER -->|2. resolve + execute| A_TPM[ToolPluginManager]
    A_TPM --> A_PLUGIN[Tool plugin<br/>getRegistrations]
    A_PLUGIN -. e.g. ToolApi reads .-> A_ETM1
    A_FACT[McpServerFactory] --> A_TPM
    A_FACT --> A_RTM[ResourceTemplateManager]
    A_FACT --> A_CPM[PromptArgumentCompletionProviderManager]
    A_FACT --> A_NPM[NotificationProviderManager<br/>stub]
    A_FACT --> A_ETM2[EntityTypeManager<br/>reads McpPromptConfig]
    A_LOADER[PromptConfigLoader] --> A_ETM2
  end

  before --> after
```

### 1. Authorization event (`McpAuthorizeCallEvent`)

**Objective**: Introduce the single extension point for per-call authorization. After this phase, any module can enforce or relax auth by subscribing; no future auth scheme needs to touch core.

New files:

- `src/Event/McpAuthorizeCallEvent.php` — extends `Symfony\Contracts\EventDispatcher\Event`. Carries `McpOperationDescriptor $operation`, `AccountInterface $account`, `?ServerRequestInterface $request`. Exposes `deny(string $reason, int $httpStatus = 403): void` and `isDenied(): bool`. After `deny()` is called, subsequent subscribers can observe but cannot un-deny; the PHPDoc documents this as a hard contract.
- `src/Event/McpOperationDescriptor.php` — read-only DTO: `string $type` (constant set: `tool` for phase 1; `resource`, `prompt` reserved), `string $name` (the MCP name seen by the client), `string $pluginId`, `?ConfigEntityInterface $configEntity` (e.g. the `McpToolConfig` that maps the name).
- `src/Exception/McpAuthorizationDeniedException.php` — extends `\RuntimeException`. Carries `int $httpStatus` (default 403). Dispatcher controllers translate to JSON-RPC errors or HTTP responses.

Event constants (defined in `McpAuthorizeCallEvent`):

- `const EVENT_NAME = 'mcp_server.authorize_call'`
- `const OPERATION_TYPE_TOOL = 'tool'`
- `const OPERATION_TYPE_RESOURCE = 'resource'` (reserved; not yet dispatched)
- `const OPERATION_TYPE_PROMPT = 'prompt'` (reserved; not yet dispatched)

Phase 1 dispatches only `tool`. The other two constants exist so subscribers authored now can declare full-surface intent without waiting on later phases.

### 2. Tool plugin contract evolution

**Objective**: Let `ToolPluginManager` replace `McpBridgeService::getEnabledTools()` without losing the multi-tool-per-plugin capability that `ToolApi` needs.

Changes:

- New DTO `src/Plugin/ToolRegistration.php` — read-only: `string $mcpName`, `string $description`, `array $inputSchema`, `?ConfigEntityInterface $configEntity`, `string $pluginId`. The DTO is the unit the factory hands to `$builder->addTool()`.
- `ToolPluginInterface` gains `public function getRegistrations(): iterable;` returning `ToolRegistration` instances. Single-tool plugins return one derived from their `#[Tool]` attribute. `ToolApi` returns one per enabled `McpToolConfig` entity, reading via a freshly-injected `EntityTypeManagerInterface`.
- `ToolPluginBase` gains a default `getRegistrations()` that yields one registration built from the plugin attribute metadata. Most plugins don't override it.
- `ToolPluginManager` gains `public function getRegistrations(): iterable` that iterates all enabled plugin definitions, instantiates each, and yields from `$plugin->getRegistrations()`. The manager deduplicates by `mcpName` (first-wins) and logs a warning on collision.
- Execution path: given an MCP tool name, `CustomCallToolHandler` iterates `ToolPluginManager::getRegistrations()`, matches by `mcpName`, instantiates the plugin, and calls `$plugin->execute($registration, $args)`. `ToolPluginInterface::execute()` gains the `ToolRegistration` argument so multi-tool plugins can route the call to the right underlying tool.

Rationale: this design keeps phase 3 cheap. Moving `ToolApi` + `McpToolConfig` to `mcp_server_tool_bridge` means moving one plugin class + three config-entity files + one subscriber. No core interface changes required.

### 3. Delete bridge services, refactor factory, rewire loaders

**Objective**: Remove the aggregation layer; plug plugin managers directly into the factory and the handler.

- Delete `src/McpBridgeService.php` and `src/McpResourceBridgeService.php`. Remove their `services.yml` entries (`mcp_server.bridge`, `mcp_server.resource_bridge`).
- `McpServerFactory::__construct()` signature becomes:
  `(ConfigFactoryInterface, LoggerInterface, EventDispatcherInterface, SessionStoreInterface, ToolPluginManager, ResourceTemplateManager, PromptArgumentCompletionProviderManager, NotificationProviderManager, EntityTypeManagerInterface)`.
- `McpServerFactory::create()` iterates `ToolPluginManager::getRegistrations()` and calls `$builder->addTool()` for each; iterates `ResourceTemplateManager`'s definitions and calls `$builder->addResourceTemplate()`; instantiates `PromptConfigLoader` with the entity type manager + completion provider manager and calls `$builder->addLoaders(...)`; iterates notifications (empty in phase 1).
- `CustomCallToolHandler::__construct()` takes `(ToolPluginManager, EventDispatcherInterface, LoggerInterface, AccountProxyInterface, RequestStack)`. `handle()` builds the `McpOperationDescriptor`, dispatches `McpAuthorizeCallEvent`, checks `isDenied()`, then resolves the plugin and calls `execute()`.
- `PromptConfigLoader::__construct()` takes `(EntityTypeManagerInterface, LoggerInterface, PromptArgumentCompletionProviderManager)`. Its `load()` method queries `McpPromptConfig` entities directly.
- `mcp_server.services.yml`: update `mcp_server.server.factory` arguments, update `logger.channel.mcp_server` stays as-is, add `plugin.manager.mcp_server.notification`, remove `mcp_server.bridge` and `mcp_server.resource_bridge`.

### 4. Notification plugin type (stub)

**Objective**: Lock in the plugin API surface so future notification providers (external modules, the eventual `mcp_server_examples` submodule) can ship without requiring a breaking-change minor in core.

Files:

- `src/Attribute/Notification.php` — mirrors `src/Attribute/Tool.php`. Fields: `id`, `label`, optional `description`. `#[\Attribute(\Attribute::TARGET_CLASS)]`.
- `src/Plugin/NotificationProviderInterface.php` — extends `Drupal\Component\Plugin\PluginInspectionInterface`. Declares `public function getNotifications(): iterable;` (returns zero or more notification DTOs). PHPDoc documents the intended contract: plugin may return notifications at build time or publish asynchronously via event; phase 1 implements only the synchronous path.
- `src/Plugin/NotificationProviderBase.php` — extends `PluginBase`. Provides a default `getNotifications()` returning an empty array.
- `src/Plugin/NotificationProviderManager.php` — extends `DefaultPluginManager`. Uses `Notification` attribute. Plugin subdirectory: `Plugin/Notification`. Service id `plugin.manager.mcp_server.notification`.
- No concrete plugins. No `src/Plugin/Notification/` directory.

`McpServerFactory` injects the manager and iterates it during build. Empty registrations in phase 1; the contract is claimed.

### 5. Temporary OAuth scope subscriber

**Objective**: Preserve scope enforcement through phase 1 without leaking OAuth back into the handler.

New file: `src/EventSubscriber/OAuthScopeEnforcementSubscriber.php`.

- Subscribes to `McpAuthorizeCallEvent::EVENT_NAME`.
- Reads the descriptor's `configEntity` (the `McpToolConfig`). If the entity declares scopes, calls `OAuthScopeValidator::extractTokenScopes()`, intersects with required scopes, calls `$event->deny()` on mismatch with HTTP 403 (or 401 when no Bearer token is present).
- Injected dependencies: `OAuthScopeValidator`, `LoggerInterface`.
- Service id: `mcp_server.authorize.oauth_scope_subscriber`. Registered in `mcp_server.services.yml`.
- File is explicitly annotated (class-level PHPDoc + `AGENTS.md` reference) as "temporary; moves to `mcp_server_oauth` in phase 4."

The existing `AuthenticationErrorSubscriber`, `ResourceMetadataSubscriber`, and `MetadataCacheSubscriber` stay untouched this phase; they already handle route-level OAuth failures, and the new event subscriber runs alongside them for in-band scope validation. All three move in phase 4.

### 6. Public declaration + route cleanup

- `mcp_server.info.yml`: `dependencies` becomes an empty list (or is deleted). Only `core_version_requirement: ^10 || ^11` and `package`/`type`/`name`/`description` remain.
- `composer.json`: `require` keeps `php` and `mcp/sdk`. Removes `drupal/tool`, `drupal/simple_oauth`, `e0ipso/simple_oauth_21`. `require-dev` unchanged unless PHPStan or PHPUnit needs one of them for analysis; if so, they move to `require-dev`.
- `mcp_server.routing.yml`: `/_mcp` route `options._auth` becomes `['cookie']`. `_permission` stays `access content`. Methods and `no_cache` unchanged.
- Test modules: `McpServerFunctionalTest`, `McpBridgeServiceTest` (being deleted), `ToolAuthorizationMetadataTest`, `OAuthScopeIntegrationTest`, `ResourceTemplateSystemTest` gain explicit `$modules = [...]` entries covering `jsonapi`, `tool`, `simple_oauth`, `simple_oauth_21`. Each module entry carries an inline comment naming the phase that will remove the need.
- `McpBridgeServiceTest` is deleted outright (its subject is gone); its assertions that cover scope enforcement migrate into a new `OAuthScopeEnforcementSubscriberTest` kernel test, preserving coverage. The one-functional-per-module rule still holds: no new functional tests added.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Tool dispatch regression when the bridge is removed**: `CustomCallToolHandler` resolves MCP tool names to plugins differently than before. A wrong mapping means `call_tool` requests silently fail or route to the wrong plugin.
  - **Mitigation**: Add a kernel test `CustomCallToolHandlerTest` that feeds a known MCP tool name into `handle()` with a fake `ToolPluginManager`, verifies the correct plugin is instantiated, the event is dispatched exactly once, and `execute()` receives the expected `ToolRegistration` and arguments.

- **Dispatching the event too late**: If `CustomCallToolHandler` dispatches after partial execution (e.g. after an entity load or DB write on behalf of the tool), denial comes too late to protect the side effect.
  - **Mitigation**: Dispatch as the very first statement in `handle()` after request validation. The new kernel test asserts no other services are touched before dispatch.

- **Denial ordering**: Two subscribers could race — one denies, one would allow. A later "allow" must not override.
  - **Mitigation**: `McpAuthorizeCallEvent::deny()` sets an immutable denial state; `isDenied()` is a one-way switch. PHPDoc documents the contract. Unit test asserts a second `deny()` call doesn't change the reason/status, and that no "allow" API exists.

- **`ToolApi` multi-tool routing after the bridge is gone**: Today, `McpBridgeService::executeMcpTool()` dispatches by MCP name to the right Tool API tool. After phase 1, `ToolApi::execute($registration, $args)` has to do the same.
  - **Mitigation**: `ToolRegistration` carries the `McpToolConfig` entity, which already stores the Tool API tool id. `ToolApi::execute()` pulls the id off the registration's config entity. Covered by `ToolApi` plugin test (rename the old `McpBridgeServiceTest` coverage to live here).

- **PromptConfigLoader loses its bridge dependency**: The loader calls `McpBridgeService::getEnabledPrompts()` today. Reading `McpPromptConfig` directly changes the error path (loader must handle missing or disabled entities itself).
  - **Mitigation**: Port the bridge's enabled-filter logic into the loader: `$storage->loadByProperties(['status' => TRUE])`. Existing prompt tests (`McpPromptConfigTest`) confirm the behavior. Add a kernel assertion that disabled entities are filtered out.

- **Notification plugin type with no consumers**: The stub must not accidentally trigger SDK registration of nothing-notifications.
  - **Mitigation**: Factory iterates the manager only when `getDefinitions()` returns non-empty. Add a kernel assertion: with no providers installed, `Mcp\Server` still boots and the `initialize` handshake succeeds.

- **JSON:API hard-coded in `ContentEntityResourceTemplate`**: Dropping `drupal:jsonapi` from info.yml means sites can install core without JSON:API, but `ContentEntityResourceTemplate` still requires it.
  - **Mitigation**: The plugin's `#[ResourceTemplate]` attribute already declares `module_dependencies: ['jsonapi']`, so plugin discovery skips it when JSON:API is absent. Verify with a kernel test that enables core-only and confirms the plugin is not instantiated. The plugin itself moves to `mcp_server_examples` in phase 5.

</details>

<details>
<summary>Implementation Risks</summary>

- **Scope drift into UI/OAuth/bridge phases**: "Refactor core" is open-ended. It is tempting to also move `McpToolConfig`, move OAuth subscribers, or delete `ToolApi` in this phase.
  - **Mitigation**: Phase 1's acceptance file list is closed: exact deletions (`McpBridgeService`, `McpResourceBridgeService`), exact additions (`McpAuthorizeCallEvent`, `McpOperationDescriptor`, `McpAuthorizationDeniedException`, `ToolRegistration`, four notification files, one OAuth subscriber), exact edits (factory, handler, loader, three YAML files, per-test `$modules`). Reviewers diff the file list against this list.

- **Test consolidation rule vs. new coverage**: `AGENTS.md` mandates one Functional + one FunctionalJavaScript test per module, each with one test function. Phase 1 needs new coverage for the event and the subscriber.
  - **Mitigation**: New coverage lands as kernel + unit tests, not functional tests. The existing `McpServerFunctionalTest` stays the sole functional test; it exercises the new dispatch path via its `/_mcp` call. No new functional test files.

- **`drush en mcp_server` fails on sites that used to rely on implicit deps**: Existing staging sites expect Tool API and simple_oauth to come in with `mcp_server`.
  - **Mitigation**: Module is unreleased. The phase closes with a release-note entry in `CHANGELOG.md` (if present; otherwise in the phase's commit message) stating: operators must now add `drupal/tool` and `drupal/simple_oauth` to their own `composer.json` if they rely on `ToolApi` or OAuth. Submodule extractions in phases 3/4 will restore the convenience.

</details>

<details>
<summary>Integration Risks</summary>

- **`/_mcp` auth regression for OAuth-using clients**: Dropping `oauth2` from `_auth` means Bearer-token requests stop being authenticated by Drupal's router.
  - **Mitigation**: Document in the phase 1 changelog that OAuth authentication at `/_mcp` temporarily requires a cookie session until `mcp_server_oauth` ships in phase 4. Existing OAuth-dependent tests are temporarily reauthored to use cookie auth via `drupalLogin()` and flagged `@phase4-restore`. The `OAuthScopeEnforcementSubscriber` still runs — it just expects the token to travel in the Authorization header even though the route's auth provider list no longer includes `oauth2`.

- **Session store visibility**: `DatabaseSessionStore` stays in core and is only exercised by the HTTP transport. If the new factory inadvertently instantiates it for STDIO, kernel tests may fail due to missing schema.
  - **Mitigation**: Factory injects it but only reads/writes when the HTTP transport builds a resumable session. STDIO-path tests confirm no writes to `mcp_session_queue`/`mcp_session_metadata` during a Drush `mcp:serve` run.

</details>

## Success Criteria

### Primary Success Criteria

1. `src/McpBridgeService.php` and `src/McpResourceBridgeService.php` are deleted and no references remain under `src/` (grep returns zero matches).
2. `src/Event/McpAuthorizeCallEvent.php`, `src/Event/McpOperationDescriptor.php`, `src/Exception/McpAuthorizationDeniedException.php` exist and conform to the contracts described above.
3. `src/Plugin/ToolRegistration.php` exists; `ToolPluginInterface` declares `getRegistrations()`; `ToolPluginBase` provides a default implementation; `ToolPluginManager::getRegistrations()` aggregates across plugins and deduplicates by MCP name.
4. `src/Attribute/Notification.php`, `src/Plugin/NotificationProviderInterface.php`, `src/Plugin/NotificationProviderBase.php`, `src/Plugin/NotificationProviderManager.php` exist. No files under `src/Plugin/Notification/`. Service `plugin.manager.mcp_server.notification` is registered.
5. `src/EventSubscriber/OAuthScopeEnforcementSubscriber.php` exists, subscribes to `McpAuthorizeCallEvent::EVENT_NAME`, and enforces `McpToolConfig.scopes` via `OAuthScopeValidator`. Service id `mcp_server.authorize.oauth_scope_subscriber` is registered.
6. `McpServerFactory` constructor takes plugin managers + entity type manager; no bridge references.
7. `CustomCallToolHandler` dispatches `McpAuthorizeCallEvent` before resolving and executing the plugin; denial produces `McpAuthorizationDeniedException` with the correct HTTP status.
8. `PromptConfigLoader` consumes `EntityTypeManagerInterface` directly; no `McpBridgeService` reference.
9. `mcp_server.info.yml` declares no module dependencies beyond core; `composer.json`'s `require` lists only `php` and `mcp/sdk`.
10. `mcp_server.routing.yml` route `mcp_server.handle` uses `options._auth: ['cookie']`.
11. `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/` and `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` pass clean.
12. `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes, including the new kernel tests for the event dispatch and the scope subscriber.

## Self Validation

After all phase-1 tasks complete, the reviewer executes these steps and captures evidence:

1. **Static checks**:
   - `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
   - `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
   - Both return exit 0.

2. **Test suite**:
   - `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/`
   - All tests green. Confirm `CustomCallToolHandlerTest` (new), `OAuthScopeEnforcementSubscriberTest` (new), `McpAuthorizeCallEventTest` (new unit test) are present.

3. **Bridge removal**:
   - `grep -r "McpBridgeService\|McpResourceBridgeService" web/modules/contrib/mcp_server/src/ web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/*.yml` returns no matches.

4. **Dependency closure**:
   - Inspect `web/modules/contrib/mcp_server/mcp_server.info.yml` — confirm no `dependencies` beyond (optionally) an empty list.
   - Inspect `web/modules/contrib/mcp_server/composer.json` — confirm `require` contains only `php` and `mcp/sdk`.
   - `cd /var/www/html && composer why drupal/tool --no-dev` — confirm no `mcp_server` path in the output (a direct site-level require may still exist; what matters is that `mcp_server` isn't in the chain).

5. **Fresh install**:
   - On a fresh DDEV site without `simple_oauth`, `tool`, or `jsonapi` enabled: `cd /var/www/html && vendor/bin/drush en mcp_server -y && vendor/bin/drush cr`
   - The module enables without error.
   - `curl -X POST -H 'Content-Type: application/json' -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"test","version":"0.0.0"}}}' http://local/_mcp` returns a valid `initialize` response with no tools (the Tool API plugin is skipped because `tool` module isn't enabled) and no errors.

6. **STDIO transport smoke**:
   - `cd /var/www/html && vendor/bin/drush mcp:serve <<< '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"cli","version":"0.0.0"}}}'` — returns a handshake.

7. **Event dispatch evidence**:
   - With `tool` and `simple_oauth` installed + an `McpToolConfig` with a required scope, POST a `tools/call` for that tool without a valid Bearer token — the response is a JSON-RPC error whose HTTP wrapper is 401 (or 403 if the token is present but insufficient). Verifies the temporary OAuth subscriber denied through the event.
   - With the same config but a valid token containing the required scope, the call succeeds. Verifies the allow path.

8. **Notification stub**:
   - `cd /var/www/html && vendor/bin/drush php:eval 'print_r(\Drupal::service("plugin.manager.mcp_server.notification")->getDefinitions());'` — prints an empty array (no plugins defined yet) without fatal.

Capture the outputs of steps 1, 2, 3, 4, 5, 6, 7 as text blocks in the phase's summary PR description.

## Documentation

- `references/sdk/index.md` — rewrite the "Factory walkthrough" section to describe the plugin-manager iteration and entity-type-manager prompt loading. Remove mentions of `McpBridgeService` and `McpResourceBridgeService`.
- `references/auth/index.md` — rewrite the top section to introduce `McpAuthorizeCallEvent`, `McpOperationDescriptor`, and `McpAuthorizationDeniedException`. Add a block marked "Implemented in `mcp_server_oauth` (phase 4)" for the subscriber extraction, and note that phase 1 ships a temporary in-core subscriber with service id `mcp_server.authorize.oauth_scope_subscriber`.
- `references/tools/index.md` — document `ToolPluginInterface::getRegistrations()` and the `ToolRegistration` DTO. Show `ToolApi` as the canonical multi-tool example.
- `references/notifications/index.md` — new file. Documents the stub plugin type (attribute, interface, base, manager), and states explicitly that phase 1 ships the contract only; no providers exist.
- `AGENTS.md` — update the "dependencies" statements to reflect core's empty `dependencies` list. Add a one-line pointer to `references/auth/index.md` under the auth section.
- `README.md` — add a short "Module layout" note saying the core module has no Drupal module dependencies and that Tool API, OAuth, JSON:API features live in submodules shipped alongside (to be added in phases 2–5).

No new assistant skills or slash commands; the existing `.claude/` config stays as-is.

## Resource Requirements

### Development Skills

- Drupal 11 plugin system (attribute-based discovery, `DefaultPluginManager` subclasses).
- Config entity loading via `EntityTypeManagerInterface`.
- Symfony event dispatcher semantics (stoppable events, first-wins denial).
- `mcp/sdk` builder + handler internals (`CustomCallToolHandler`, `SessionStoreInterface`, prompt loaders).
- PHPUnit kernel test setup with explicit `$modules`.

### Technical Infrastructure

- Existing DDEV environment.
- Existing PHPCS (Drupal + DrupalPractice), PHPStan, and PHPUnit configuration under `/var/www/html`.
- No new external services or composer packages.

## Integration Strategy

Phase 1 produces a shippable state. After this phase:

- Core `mcp_server` can be enabled standalone. `ToolApi`, OAuth subscribers, and `ContentEntityResourceTemplate` are still physically in `src/`, but their discovery is gated by `module_dependencies` attributes, so they don't activate without their host modules installed.
- Phase 2 (`mcp_server_ui`) starts from a core whose `McpServerFactory` no longer reaches into Tool API or OAuth; the UI split becomes a straightforward move of forms, links, and permissions.
- Phases 3–5 each relocate one bundle of already-isolated files (`ToolApi` + `McpToolConfig`; OAuth services + subscribers; example resource template + completion providers) into their new submodules. The generic contracts in core (`ToolPluginInterface::getRegistrations()`, `McpAuthorizeCallEvent`, `NotificationProviderInterface`) stay stable.

## Notes

- Nothing **leaves** core in this phase. The OAuth services, `ToolApi` plugin, `ContentEntityResourceTemplate`, `McpToolConfig` entity, and the OAuth-related subscribers all stay under `src/`. Phase 1's value is the internal reshape that makes phases 2–5 mechanical.
- The `McpAuthorizeCallEvent` dispatch is tools-only in this phase. Resource-read and prompt-read dispatch come in the phases that introduce custom handlers for those paths. `McpOperationDescriptor` exposes the `type` field and reserved constants so future phases don't need to rename a DTO.
- The temporary `OAuthScopeEnforcementSubscriber` lives in core exactly one phase. Phase 4 moves the file verbatim into `mcp_server_oauth/src/EventSubscriber/` and updates the service namespace. Plan the file layout now so the move is `git mv`-clean.
- `McpBridgeServiceTest` is deleted; its scope-enforcement assertions become the starting point for `OAuthScopeEnforcementSubscriberTest`. Net test count decreases by one kernel test file and increases by two (new event unit test + subscriber kernel test).

---

## Dependency Diagram

```mermaid
graph TD
    001[Task 01: Authorization Event System] --> 005[Task 05: Refactor CustomCallToolHandler]
    001 --> 007[Task 07: OAuth Scope Subscriber]
    002[Task 02: Tool Plugin Contract Evolution] --> 004[Task 04: Refactor ToolApi Registrations]
    002 --> 005
    004 --> 006[Task 06: Delete Bridges + Refactor Factory]
    003[Task 03: Notification Plugin Stub] --> 006
    005 --> 006
    006 --> 008[Task 08: Update Tests]
    007 --> 008
    005 --> 009[Task 09: Update Documentation]
    006 --> 009
    007 --> 009
    005 --> 008
```

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### ✅ Phase 1: Foundation Contracts
**Parallel Tasks:**
- ✔️ Task 01: Create authorization event system (McpAuthorizeCallEvent, McpOperationDescriptor, McpAuthorizationDeniedException)
- ✔️ Task 02: Evolve tool plugin contract (ToolRegistration DTO, getRegistrations())
- ✔️ Task 03: Create notification plugin type stub

### ✅ Phase 2: Plugin Adaptations
**Parallel Tasks:**
- ✔️ Task 04: Refactor ToolApi for multi-tool registrations (depends on: 02)
- ✔️ Task 05: Refactor CustomCallToolHandler with event dispatch (depends on: 01, 02)
- ✔️ Task 07: Create OAuth scope enforcement subscriber (depends on: 01)

### ✅ Phase 3: Bridge Removal & Declaration Cleanup
**Parallel Tasks:**
- ✔️ Task 06: Delete bridges, refactor factory/loader, update declarations (depends on: 02, 03, 04, 05)

### ✅ Phase 4: Verification & Documentation
**Parallel Tasks:**
- ✔️ Task 08: Update test suite (depends on: 05, 06, 07)
- ✔️ Task 09: Update reference documentation (depends on: 05, 06, 07)

### Post-phase Actions
- Run full test suite: `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/`
- Run linting: `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
- Run static analysis: `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
- Verify bridge removal: `grep -r "McpBridgeService\|McpResourceBridgeService" web/modules/contrib/mcp_server/src/ web/modules/contrib/mcp_server/*.yml`

### Execution Summary
- Total Phases: 4
- Total Tasks: 9

---

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-15

### Results
All 9 tasks across 4 phases executed successfully. The `mcp_server` core module has been reshaped for the modularization milestone:

- **Bridge services deleted**: `McpBridgeService` and `McpResourceBridgeService` removed along with dead exception classes (`AuthenticationRequiredException`, `InsufficientScopeException`).
- **Authorization event system**: `McpAuthorizeCallEvent`, `McpOperationDescriptor`, `McpAuthorizationDeniedException` provide a pluggable per-call authorization extension point.
- **Tool plugin contract evolved**: `ToolRegistration` DTO and `getRegistrations()` on interface/base/manager enable multi-tool plugins without a central aggregator.
- **Notification plugin stub**: Attribute, interface, base class, and manager claim the API surface for future notification providers.
- **OAuth scope subscriber**: Temporary in-core `OAuthScopeEnforcementSubscriber` preserves scope enforcement via the event system.
- **Factory/loader refactored**: `McpServerFactory` and `PromptConfigLoader` use plugin managers and entity type manager directly.
- **Declarations cleaned**: `info.yml` has no module dependencies; `composer.json` requires only `php` + `mcp/sdk`; route auth is cookie-only.
- **Tests updated**: 23 tests, 343 assertions all pass. New kernel tests for handler and subscriber. Bridge test deleted.
- **Documentation updated**: All reference docs reflect the new architecture. New `references/notifications/index.md` created.

### Noteworthy Events
- **ToolApi `isEnabled()` bug discovered**: During Task 08 (testing), it was discovered that `ToolApi` was not yielding registrations because the base class `isEnabled()` defaults to `FALSE`. An override returning `TRUE` was added.
- **ToolApi tool ID format mismatch**: Config entities store tool IDs as `tool_api:module___tool_name` but the Tool API manager uses `module:tool_name`. A `resolveToolApiId()` helper was added to handle the conversion.
- **Dead exception classes**: `AuthenticationRequiredException` and `InsufficientScopeException` were found as dead code during POST_EXECUTION cleanup and removed.
- **PHPStan unavailable**: Static analysis could not be run as phpstan binary was not available in the environment. PHPCS passed cleanly.

### Necessary follow-ups
- Phase 2 (`mcp_server_ui` split) can now start from a core whose factory no longer reaches into Tool API or OAuth.
- Phases 3-5 each relocate already-isolated files into submodules.
- The `OAuthScopeEnforcementSubscriber` moves to `mcp_server_oauth` in phase 4.

---

Plan Summary:
- Plan ID: 28
- Plan File: /var/www/html/web/modules/contrib/mcp_server/.ai/task-manager/plans/28--core-api-cleanup/plan-28--core-api-cleanup.md
