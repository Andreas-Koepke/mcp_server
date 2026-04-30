# Tool Registration

How `#[Tool]` plugins produce typed plugin definitions for the MCP server
catalogue.

## ToolDefinition typed object

`ToolDefinition` (`src/Definition/ToolDefinition.php`) is the runtime plugin
definition that flows through the deriver, plugin manager, and
`McpServerFactory`. It is `final` and extends
`Drupal\Component\Plugin\Definition\PluginDefinition`. The `#[Tool]`
attribute is a separate, pure authoring surface that extends
`Drupal\Component\Plugin\Attribute\Plugin`; its `get(): ToolDefinition`
method constructs the runtime definition from the attribute's own typed
fields (this mirrors the `#[EntityType]` pattern in Drupal core, where the
attribute and the runtime definition object are distinct classes).
Derivative-only fields (`toolId`, `mcpToolConfigId`) live on
`ToolDefinition` only — they are absent from the attribute because no
developer would type them when authoring a `#[Tool]`.

| Property | Type | Description |
|----------|------|-------------|
| `id()` (method) | `string` | Plugin ID. Returned via `PluginDefinitionInterface::id()`. |
| `label` | `TranslatableMarkup` | Human-readable label (rendered as the SDK title). |
| `description` | `TranslatableMarkup` | Description (passed to the SDK). |
| `module_dependencies` | `string[]` | Module machine names this tool requires. |
| `inputSchema` | `array` | JSON Schema for input parameters. |
| `outputSchema` | `?array` | Optional JSON Schema for the tool output. |
| `readOnly` | `bool` | MCP `readOnlyHint` annotation. |
| `destructive` | `bool` | MCP `destructiveHint` annotation. |
| `idempotent` | `bool` | MCP `idempotentHint` annotation. |
| `openWorld` | `bool` | MCP `openWorldHint` annotation. |
| `toolId` | `?string` | Derivative-only: upstream tool ID this derivative wraps. |
| `mcpToolConfigId` | `?string` | Derivative-only: backing `McpToolConfig` entity id. |
| `getDeriver()` | `?class-string` | Deriver class for the base attribute (NULL on derivatives). |

The `deriver` field is stored as a private property and exposed through
`getDeriver()` / `setDeriver()` so that Drupal's `DerivativeDiscoveryDecorator`
sees the typed definition as a `DerivablePluginDefinitionInterface` instead of
falling back to its array-cast fallback path.

## Reading typed properties

```php
$definition = $manager->getDefinition('echo');
$definition->label;        // TranslatableMarkup
$definition->inputSchema;  // array
$definition->destructive;  // bool
$definition->id();         // string
```

## Derivers

Derivers receive the base typed definition and emit clones via
`withDerivative()`:

```php
$base->withDerivative(
  derivativeId: $id,
  toolId: $tool_id,
  mcpToolConfigId: $id,
  description: $description,
  inputSchema: $schema,
  destructive: $is_destructive,
);
```

The clone preserves the base attribute's class and provider (set by attribute
discovery on the base), nulls the `deriver` field, and only diverges on the
derivative-specific fields the caller passes. Subsequent reads on the
derivative use typed property access exactly like the base attribute.

## McpServerFactory aggregation

`McpServerFactory::registerTools()` is the only consumer that walks the typed
definitions:

1. Iterate `$toolPluginManager->getDefinitions()`.
2. `createInstance($plugin_id)` to obtain the plugin (which acts as the SDK's
   `RuntimeToolHandlerInterface`).
3. Skip if `$plugin->isEnabled()` is FALSE.
4. Validate the wire name against the MCP `NameValidator` regex
   (`^[a-zA-Z0-9_.\-]{1,64}$`). Skip with a warning on mismatch.
5. Deduplicate by name; first wins, collision logged as a warning.
6. Build `Mcp\Schema\ToolAnnotations` from the typed annotation flags.
7. Call `$builder->addTool(handler: $plugin, name: …, title: …, description: …,
   inputSchema: …, outputSchema: …, annotations: …)` reading every value off
   the typed `ToolDefinition`.

There is no parallel `ToolRegistration` DTO and no `getRegistration()`
indirection.

## ToolApi as canonical derivative example

`ToolApi` (`modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`) is the
bridge's single plugin; `McpToolConfigDeriver` emits one derivative per enabled
`McpToolConfig` by calling `$base->withDerivative(...)`. The derivative's
`toolId` and `mcpToolConfigId` typed properties carry everything the runtime
needs; `ToolApi::execute()` reads `$this->pluginDefinition->toolId` to dispatch
to the upstream Tool API plugin.
