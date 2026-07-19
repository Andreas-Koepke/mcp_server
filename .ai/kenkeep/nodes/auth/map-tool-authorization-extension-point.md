---
type: map
title: Tool-call authorization via Mcp\Event\RequestEvent
description: >-
  Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException
  with an HTTP status hint to deny.
tags:
  - auth
  - events
  - tools
  - extension-point
kk_schema_version: 3
kk_id: map-tool-authorization-extension-point
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Authorization for tool calls runs before SDK dispatch through `Mcp\Event\RequestEvent`. Subscribers (custom modules, or the OAuth2 companion project) inspect the request, look up any backing configuration they define, and throw `McpAuthorizationDeniedException` with an HTTP status hint to deny.

On failure the exception propagates to the controller, which translates it to the appropriate HTTP status code. See `references/auth/index.md` and `references/auth/error-handling.md`.
