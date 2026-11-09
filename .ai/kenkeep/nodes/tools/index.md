# kenkeep Index: tools

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) to learn about: Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields. #tools #derivers #tool-definition
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) to learn about: The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly. #tools #derivers #plugin-definition
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) to learn about: Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers. #tools #convention #definition
- Open [**Validate tool wire names against MCP NameValidator regex**](practice-tool-wire-name-validation.md) to learn about: Registration enforces \`^\[a-zA-Z0-9_.\\-\]{1,64}$\` per MCP spec; bad names are skipped with a warning, not fatal. #tools #validation #mcp-protocol

## Components (what exists)
- Open [**Tool dispatch flow: tools/call to plugin execute()**](map-tool-dispatch-flow.md) to learn about: tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler. #sdk #tools #dispatch #architecture
- Open [**ToolPluginInterface and ToolPluginBase contract**](map-tool-plugin-interface-and-base.md) to learn about: ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO. #tools #interface #base-class #sdk
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) to learn about: #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns. #tools #attribute #definition #derivatives
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](map-client-gateway-tool-surface.md) to learn about: Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone. #sdk #tools #client-gateway
- Open [**Core MCP tool authoring surface**](map-tool-authoring-surface.md) to learn about: Tools are plugins under src/Plugin/mcp_server/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild. #tools #plugins #authoring
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](map-tool-plugin-discovery.md) to learn about: Tool plugins live under Plugin\\mcp_server\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools. #tools #plugins #discovery #attributes
- Open [**Tool registration flow: McpServerFactory::registerTools()**](map-tool-registration-flow.md) to learn about: How the factory walks typed ToolDefinitions and registers each plugin as the SDK's RuntimeToolHandlerInterface. #tools #registration #mcp-server-factory #wiring

## By topic

### #tools
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
### #sdk
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #definition
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.
### #derivers
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
### #plugins
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #architecture
- Open [**mcp_server companion projects**](../architecture/map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](../architecture/map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**Tool dispatch flow: tools/call to plugin execute()**](map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
### #attribute
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
### #attributes
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](map-tool-plugin-discovery.md) — Tool plugins live under Plugin\\mcp_server\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
### #authoring
- Open [**Core MCP tool authoring surface**](map-tool-authoring-surface.md) — Tools are plugins under src/Plugin/mcp_server/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild.
### #base-class
- Open [**ToolPluginInterface and ToolPluginBase contract**](map-tool-plugin-interface-and-base.md) — ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO.
### #client-gateway
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #convention
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.
### #derivatives
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](../mcp/practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #discovery
- Open [**DrupalDiscoveryCache adapts cache.discovery to PSR-16**](../factory/map-discovery-cache-adapter.md) — A deliberately partial PSR-16 implementation over the cache.discovery bin; the multi-item methods throw BadMethodCallException.
- Open [**Register SDK-attribute tool directories via addDiscovery method calls**](../factory/practice-add-discovery-for-sdk-attribute-tools.md) — Modules call addMethodCall('addDiscovery', \[basePath, scanDirs\]) on mcp_server.server.factory to scan for SDK-attribute capabilities.
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](map-tool-plugin-discovery.md) — Tool plugins live under Plugin\\mcp_server\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
### #dispatch
- Open [**Tool dispatch flow: tools/call to plugin execute()**](map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
### #interface
- Open [**ToolPluginInterface and ToolPluginBase contract**](map-tool-plugin-interface-and-base.md) — ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO.
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
### #mcp-protocol
- Open [**Validate tool wire names against MCP NameValidator regex**](practice-tool-wire-name-validation.md) — Registration enforces \`^\[a-zA-Z0-9_.\\-\]{1,64}$\` per MCP spec; bad names are skipped with a warning, not fatal.
### #mcp-server-factory
- Open [**Tool registration flow: McpServerFactory::registerTools()**](map-tool-registration-flow.md) — How the factory walks typed ToolDefinitions and registers each plugin as the SDK's RuntimeToolHandlerInterface.
### #plugin-definition
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
### #registration
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory builds every discovered provider that turns itself on, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #tool-definition
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
### #validation
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](../mcp/map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
### #wiring
- Open [**Tool registration flow: McpServerFactory::registerTools()**](map-tool-registration-flow.md) — How the factory walks typed ToolDefinitions and registers each plugin as the SDK's RuntimeToolHandlerInterface.