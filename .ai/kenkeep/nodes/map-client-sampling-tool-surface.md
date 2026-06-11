---
schema_version: 2
id: map-client-sampling-tool-surface
title: >-
  Client sampling surface for tools: ClientGatewayAwareInterface +
  McpToolSamplingTrait
kind: map
tags:
  - sdk
  - tools
  - sampling
  - client-gateway
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Tools that ask the AI client to generate text implement
  ClientGatewayAwareInterface and use McpToolSamplingTrait.
---
Sampling-aware tools in this module are identified by implementing `ClientGatewayAwareInterface` and using `McpToolSamplingTrait`, located at `src/Traits/McpToolSamplingTrait.php`.

The trait exposes a `sample()` method that accepts a message (string, array, or `Content`), `max_tokens`, `timeout`, and `options`, and returns `CreateSamplingMessageResult`.

The SDK's `ReferenceHandler` passes a `ClientGateway` into `execute()` on every tool invocation, so sampling-aware tools receive the gateway automatically and call `$this->setClientGateway($gateway)` before invoking `sample()`.
