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
A `tools/call` JSON-RPC request flows: client -> SDK `Protocol::handleRequest()` -> dispatches `Mcp\Server\Event\RequestEvent` -> `ShieldedReferenceHandler` (this module) opens a fiber of its own via `FiberShield::run()` -> SDK `ReferenceHandler` matches the registered tool by name -> calls `ArrayArgumentsToolHandler::execute()`, which calls `$plugin->execute($arguments, $gateway)` -> result returned as JSON-RPC response.

The shield exists because the SDK reads every suspension of the handler fiber as a `ClientGateway` operation, while Drupal suspends the running fiber for its own scheduling (`EntityStorageBase::loadMultiple()` yields `FiberResumeType::Immediate`). Unshielded, a tool that loads an entity is answered as `text/event-stream` instead of `application/json`. `prompts/get` and `resources/read` go through the same reference handler; `completion/complete` does not, so `ShieldedCompletionProvider` wraps every completion provider the factory builds (#3585917).

The SDK passes nested JSON objects in the arguments as `\stdClass`, as of mcp/sdk 0.10. `McpServerFactory::registerTools()` wraps each tool plugin in `ArrayArgumentsToolHandler`, which converts them to arrays, because tool plugins expect arrays at every level. Handlers found through `addDiscovery()` are not wrapped: the SDK casts their arguments to each parameter's declared type, so a parameter typed `\stdClass` keeps its object (#3585966).

This module does NOT define a custom request handler for `tools/call`. Tool plugins implement `Mcp\Server\Handler\RuntimeToolHandlerInterface`, which is what lets the SDK's `ReferenceHandler` dispatch directly to `execute()`.

Registration happens in `McpServerFactory::registerTools()` via `Builder::addTool(handler: $plugin, ...)`.
