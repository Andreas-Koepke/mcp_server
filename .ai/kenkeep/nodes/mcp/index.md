---
schema_version: 2
nodes_hash: 'sha256:53565e620ef4aac3c0dd85752c0ccdc93c68cf4bc17dc37c2cdb4cbe2528a126'
node_count: 2
summary: >-
  MCP protocol naming and wire-name validation; read when working with MCP wire
  identifiers or derivatives
---
# kenkeep Index: mcp

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) to learn about: mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names. #plugins #derivatives #naming #mcp

## Components (what exists)
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) to learn about: \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character. #mcp #sdk #validation #naming

## By topic

### #mcp
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #naming
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #derivatives
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](../tools/map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #plugins
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Core MCP tool authoring surface**](../tools/map-tool-authoring-surface.md) — Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
### #sdk
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
### #validation
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Validate tool wire names against MCP NameValidator regex**](../tools/practice-tool-wire-name-validation.md) — Registration enforces \`^\[a-zA-Z0-9_.\\-\]{1,64}$\` per MCP spec; bad names are skipped with a warning, not fatal.
