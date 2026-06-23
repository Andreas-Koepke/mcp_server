---
schema_version: 2
id: map-tool-authorization-extension-point
title: Tool-call authorization via Mcp\Event\RequestEvent
kind: map
tags:
  - auth
  - events
  - tools
  - extension-point
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException
  with an HTTP status hint to deny.
---
Authorization for tool calls runs before SDK dispatch through `Mcp\Event\RequestEvent`. Subscribers (custom modules, or the OAuth2 companion project) inspect the request, look up any backing configuration they define, and throw `McpAuthorizationDeniedException` with an HTTP status hint to deny.

On failure the exception propagates to the controller, which translates it to the appropriate HTTP status code. See `references/auth/index.md` and `references/auth/error-handling.md`.
