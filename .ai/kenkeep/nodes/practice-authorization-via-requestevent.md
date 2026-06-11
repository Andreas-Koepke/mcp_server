---
schema_version: 2
id: practice-authorization-via-requestevent
title: Implement per-call authorization via the SDK's RequestEvent
kind: practice
tags:
  - auth
  - events
  - extension
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Core ships no auth-aware subscribers. Plug authorization in by subscribing to
  Mcp\Event\RequestEvent and throwing McpAuthorizationDeniedException.
---
Per-call authorization rides on the SDK's `Mcp\Event\RequestEvent`. Core `mcp_server` intentionally ships no auth-aware subscribers — the runtime is permissive at the protocol layer beyond the endpoint-level permission.

To enforce authorization, either install the OAuth2 companion project (for OAuth2 scope enforcement) or write a custom event subscriber that throws `McpAuthorizationDeniedException` for your policy (role checks, allowlists, API keys, mTLS, etc.). The contract and examples live in `references/auth/index.md`.
