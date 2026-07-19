---
type: map
title: 'Tool dispatch flow: tools/call to plugin execute()'
description: >-
  tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler ->
  plugin->execute(); no custom request handler.
tags:
  - sdk
  - tools
  - dispatch
  - architecture
kk_schema_version: 3
kk_id: map-tool-dispatch-flow
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
A `tools/call` JSON-RPC request flows: client -> SDK `Protocol::handleRequest()` -> dispatches `Mcp\Event\RequestEvent` (subscribers may throw `McpAuthorizationDeniedException` to deny) -> SDK `ReferenceHandler` matches the registered tool by name -> calls `$plugin->execute($arguments, $gateway)` -> result returned as JSON-RPC response.

This module does NOT define a custom request handler for `tools/call`. Tool plugins implement `Mcp\Server\Handler\RuntimeToolHandlerInterface`, which is what lets the SDK's `ReferenceHandler` dispatch directly to `execute()`.

Registration happens in `McpServerFactory::registerTools()` via `Builder::addTool(handler: $plugin, ...)`.
