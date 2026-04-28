# MCP Server Tool Bridge

Bridges Drupal Tool API tools (provided by `drupal/tool`) into the MCP
protocol exposed by `mcp_server`. A `McpToolConfig` config entity maps a
Tool API tool to an MCP tool name; a plugin deriver emits one
`ToolApi` plugin derivative per enabled mapping so standard MCP tool
discovery surfaces them automatically.

## Incubation Status

This submodule ships in-tree under `modules/mcp_server_tool_bridge/`
while its API stabilizes. Once two minor releases ship without
bridge-internal API changes, the module will be spun out into its own
project at `drupal/mcp_server_tool_bridge` via `git subtree split`.
Namespaces are already rooted at `Drupal\mcp_server_tool_bridge\` so
the spin-out is a mechanical move, not a rewrite.

## Core Contract

The bridge only consumes `mcp_server`'s published API surface:

- `Drupal\mcp_server\Plugin\ToolPluginInterface`
- `Drupal\mcp_server\Attribute\Tool`
- `Drupal\mcp_server\Plugin\ToolPluginManager`
- `Drupal\mcp_server\Plugin\ToolPluginBase`

It does not reach into `mcp_server`'s internal classes. It does not
depend on `simple_oauth`; OAuth concerns live in a separate submodule.

## McpToolConfig Data Shape

```yaml
id: string               # machine name; becomes the MCP wire-name suffix
tool_id: string          # Tool API tool plugin ID
description: string|null # optional description override
status: boolean          # enabled
```

The entity machine name doubles as the MCP wire-name suffix: a config
entity with `id: my_tool` is exposed as `tool_api.my_tool` on the MCP
`tools/list` endpoint. No separate `mcp_tool_name` field exists.

The entity intentionally knows nothing about authentication or
OAuth scopes. Those concerns are layered on top via third-party
settings from a separate OAuth submodule.

## Breaking Change Note

This module is unreleased. The entity provider module for
`mcp_tool_config` moved from `mcp_server` to `mcp_server_tool_bridge`.
Any pre-existing `mcp_tool_config.*.yml` configs referencing the old
provider must be removed before enabling this module.
