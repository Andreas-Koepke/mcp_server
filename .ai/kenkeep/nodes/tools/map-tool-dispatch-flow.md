---
schema_version: 2
id: map-tool-dispatch-flow
title: 'Tool dispatch flow: tools/call to plugin execute()'
kind: map
tags:
  - sdk
  - tools
  - dispatch
  - architecture
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler ->
  plugin->execute(); no custom request handler.
---
A `tools/call` JSON-RPC request flows: client -> SDK `Protocol::handleRequest()` -> dispatches `Mcp\Event\RequestEvent` (subscribers may throw `McpAuthorizationDeniedException` to deny) -> SDK `ReferenceHandler` matches the registered tool by name -> calls `$plugin->execute($arguments, $gateway)` -> result returned as JSON-RPC response.

This module does NOT define a custom request handler for `tools/call`. Tool plugins implement `Mcp\Server\Handler\RuntimeToolHandlerInterface`, which is what lets the SDK's `ReferenceHandler` dispatch directly to `execute()`.

Registration happens in `McpServerFactory::registerTools()` via `Builder::addTool(handler: $plugin, ...)`.
