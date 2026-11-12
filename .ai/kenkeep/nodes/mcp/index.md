# kenkeep Index: mcp

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) to learn about: mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names. #plugins #derivatives #naming #mcp

## Components (what exists)
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) to learn about: \`Mcp\\Server\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character. #mcp #sdk #validation #naming

## By topic

### #mcp
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Server\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
- Open [**{{ name }} placeholders are a module convention, not MCP spec**](../prompts/map-name-placeholders-are-a-module-convention-not-mcp-spec.md) — MCP defines prompt arguments and composed messages but no placeholder syntax; {{ name }} is this module's template format.
### #naming
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Server\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #derivatives
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](../tools/map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #plugins
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #sdk
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #validation
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Server\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.