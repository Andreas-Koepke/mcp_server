# Tool API Bridge

How `drupal/tool` module tools become MCP tools.

`ToolApi` (`src/Plugin/Tool/ToolApi.php`) is a `#[Tool(id: 'tool_api')]` plugin that wraps
the Tool API module's `ToolManager`.

## Schema conversion

`convertToMcpSchema()` transforms Tool API's `ToolDefinition` objects into MCP JSON
Schema format: maps data types, converts constraints (length, range, regex, enum), and
handles nested complex types recursively.

## Argument handling

- `upcastArgument()` — converts MCP input values to Tool API types (e.g., loading entities
  from IDs)
- `downcastEntityValues()` — converts entity objects in results back to serializable data

## Entity handle tokens

For entity references in tool results, creates opaque handle tokens via
`PrivateTempStore`. These tokens can be passed back in subsequent tool calls to reference
the same entities without exposing internal IDs.
