---
id: 6
group: "documentation"
dependencies:
  - 3
  - 4
status: "completed"
created: "2026-04-15"
skills:
  - documentation
---
# Documentation Updates

## Objective
Update all documentation to reflect the new `mcp_server_oauth` submodule layout, the event-driven auth model, and removal of OAuth from core.

## Skills Required
- documentation: Technical writing, Markdown, Drupal module documentation conventions.

## Acceptance Criteria
- [ ] `references/auth/index.md` documents the event-driven auth model: `McpAuthorizeCallEvent`, the `deny()` finality contract, how `mcp_server_oauth` subscribes, and how to write a custom subscriber for alternative schemes.
- [ ] `modules/mcp_server_oauth/README.md` exists with quick-start: enable module, edit tool config, pick mode/scopes, example request/response.
- [ ] Root `README.md` mentions `mcp_server_oauth` in the modules section.
- [ ] Root `AGENTS.md` has no stale `simple_oauth*` references in core dependency lists; points to `references/auth/index.md`.
- [ ] No stale references to core OAuth classes remain in any documentation file.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Documentation must match the actual implemented API (verify class names, method signatures against code from tasks 2-4).
- Include a custom subscriber example in `references/auth/index.md` showing how to implement API key auth via `McpAuthorizeCallEvent`.

## Input Dependencies
- Task 3: Authorization and route subscribers must be implemented to document accurately.
- Task 4: Form alter must be implemented to document the UI flow.

## Output Artifacts
- Updated `references/auth/index.md`
- New `modules/mcp_server_oauth/README.md`
- Updated root `README.md`
- Updated root `AGENTS.md` (if stale refs found)

## Implementation Notes

<details>
<summary>Detailed guidance</summary>

### `references/auth/index.md`

This file should be finalized to document the post-phase-1/phase-4 auth model:

1. **Overview**: Core is auth-agnostic. It dispatches `McpAuthorizeCallEvent` during tool execution. Auth policy is enforced by subscribers in opt-in modules.
2. **McpAuthorizeCallEvent API**: Document the event's properties (`operation`, `request`, `account`), the `deny($reason, $status)` method, and the finality contract (once denied, cannot be un-denied).
3. **mcp_server_oauth subscriber**: Explain how `McpAuthorizeOAuthSubscriber` reads third-party settings and validates scopes.
4. **Custom subscriber example**: Show a minimal subscriber for API key auth:
   ```php
   final class ApiKeyAuthSubscriber implements EventSubscriberInterface {
     public static function getSubscribedEvents(): array {
       return [McpAuthorizeCallEvent::class => 'onAuthorize'];
     }
     public function onAuthorize(McpAuthorizeCallEvent $event): void {
       // Custom logic here...
     }
   }
   ```
5. **Route _auth alteration**: Explain how to add custom auth providers via `RouteSubscriber::alterRoutes()`.
6. **Third-party settings**: Document the `mcp_server_oauth` namespace for per-tool OAuth config.

### `modules/mcp_server_oauth/README.md`

Quick-start format:
1. Requirements (simple_oauth, simple_oauth_21)
2. Installation (`drush en mcp_server_oauth`)
3. Configuration (edit tool config -> OAuth section -> set mode + scopes)
4. How it works (brief: subscribes to McpAuthorizeCallEvent)
5. Disabling (third-party settings become dormant)

### Root README.md

Add a line in the modules/submodules section:
- `mcp_server_oauth` — Opt-in OAuth2 scope-based authorization for MCP tools. Requires `simple_oauth` and `simple_oauth_21`.

### Root AGENTS.md

Verify no stale `simple_oauth*` references in the core dependency context. Add pointer: "For authentication architecture, see `references/auth/index.md`."

</details>
