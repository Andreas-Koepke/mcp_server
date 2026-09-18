---
type: map
title: >-
  Client gateway surface for tools: execute() argument and
  ClientGatewayAwareInterface
description: >-
  Tool plugins get the SDK ClientGateway as the second execute() argument;
  ClientGatewayAwareInterface hands it to code behind a tool, such as the
  bridge. McpToolSamplingTrait is gone.
tags:
  - sdk
  - tools
  - client-gateway
kk_schema_version: 3
kk_id: map-client-gateway-tool-surface
kk_derived_from: []
kk_relates_to:
  - map-tool-plugin-interface-and-base
  - map-tool-dispatch-flow
kk_depends_on: []
kk_confidence: high
---
Every MCP tool plugin receives the SDK `ClientGateway` as the second argument of `execute(array $arguments, ClientGateway $gateway)`. The SDK's `ReferenceHandler` passes it on every invocation, so a tool that talks to the client (`progress()`, `elicit()`, `notify()`) uses that argument directly.

`ClientGatewayAwareInterface` (`src/ClientGatewayAwareInterface.php`) exists for code that runs behind an MCP tool but is not the plugin itself. `mcp_server_tool_bridge` checks it in `ToolApi::execute()` and calls `setClientGateway()` on the backing Tool API tool before running it. Nothing in this module calls `setClientGateway()`.

`McpToolSamplingTrait` was removed in https://git.drupalcode.org/project/mcp_server/-/work_items/3585927. `mcp/sdk` 0.8 deprecated Sampling (SEP-2577) together with `ClientGateway::log()` and `listRoots()`, and the module is in beta, so the helper went without a deprecation step. A tool that still wants sampling calls `$gateway->sample()` and sees the SDK's own `@deprecated` notice in PHPStan.

<!-- kk:related:start -->
# Related

- Related: [map-tool-plugin-interface-and-base](/tools/map-tool-plugin-interface-and-base.md)
- Related: [map-tool-dispatch-flow](/tools/map-tool-dispatch-flow.md)
<!-- kk:related:end -->
