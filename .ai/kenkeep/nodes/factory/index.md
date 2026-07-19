# kenkeep Index: factory

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
_None yet._

## Components (what exists)
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) to learn about: McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared. #sdk #server #factory #lifecycle
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) to learn about: Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path. #capabilities #build #tools #prompts #resources
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) to learn about: The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities. #factory #plugin-managers #di
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) to learn about: Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess(). #resources #factory #registration

## By topic

### #factory
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #resources
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #build
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #capabilities
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #di
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #lifecycle
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #plugin-managers
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #prompts
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #registration
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #sdk
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
### #server
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #tools
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](../tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](../tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](../tools/practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.