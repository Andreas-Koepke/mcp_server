# Conventions

Cross-cutting conventions that apply to every plugin type in `mcp_server`.

## Derivative plugin ID separator

Drupal core encodes derivative plugin IDs as `base_plugin_id:derivative_id`.
The MCP `NameValidator` (`Mcp\Capability\Tool\NameValidator`) rejects `:` in
tool, prompt, and resource names. `mcp_server` exposes plugin IDs directly as
MCP wire names, so any deriver attached to an `mcp_server` plugin manager
producing a `:`-encoded ID would emit an invalid name. To prevent that,
`mcp_server` swaps the encoding to `.` at the discovery layer for plugin
managers whose plugin IDs are exposed on the wire.
