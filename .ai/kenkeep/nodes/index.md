---
schema_version: 2
nodes_hash: 'sha256:8e5ded345bbaae09f22e0e7da3d118a14d40a6f90ca4a507d83e7eeee8f5a632'
node_count: 1
---
# kenkeep Index

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
- Load [`architecture/`](architecture/index.md) for more information on Core scope, companion projects, and SDK handler bridge architecture; read when changing module boundaries or dependencies.
- Load [`auth/`](auth/index.md) for more information on MCP authorization and auth-error wiring in core; read when working with per-call authorization, RequestEvent, or HTTP error mapping.
- Load [`conventions/`](conventions/index.md) for more information on PHP code style, commits, and project conventions; read when formatting code or writing commits.
- Load [`factory/`](factory/index.md) for more information on McpServerFactory construction and capability registration; read when changing server build or factory wiring.
- Load [`gitlab/`](gitlab/index.md) for more information on GitLab workflow, issue labels, and CLI tooling; read when managing issues or merge requests.
- Load [`http/`](http/index.md) for more information on HTTP /_mcp endpoint, transport, and permission setup; read when changing HTTP entry points or middleware.
- Load [`mcp/`](mcp/index.md) for more information on MCP protocol naming and wire-name validation; read when working with MCP wire identifiers or derivatives.
- Load [`policy/`](policy/index.md) for more information on Project policies such as no BC layers and no runtime code generation; read when considering compatibility or security policy.
- Load [`prompts/`](prompts/index.md) for more information on MCP prompt config entities, registration, and argument completion; read when working with prompts or prompt arguments.
- Load [`references/`](references/index.md) for more information on Topical references/ documentation tree and cross-reference conventions; read when updating docs or cross-references.
- Load [`resources/`](resources/index.md) for more information on MCP resource providers, templates, and cacheability; read when adding or changing resource providers.
- Load [`sessions/`](sessions/index.md) for more information on MCP session persistence, TTL, and garbage collection; read when working with session storage or lifecycle.
- Load [`testing/`](testing/index.md) for more information on Test commands, scope, and functional-test budget; read when adding tests or changing test strategy.
- Load [`tools/`](tools/index.md) for more information on MCP tool plugin system, discovery, registration, and dispatch; read when authoring, discovering, or registering tools.

## Conventions (how we build)
_None yet._

## Components (what exists)
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) to learn about: Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path. #capabilities #build #tools #prompts #resources

## By topic

### #build
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #capabilities
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #prompts
- Open [**How completion providers reach the SDK at registration**](prompts/map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
- Open [**Prompt registration via McpServerFactory**](prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Completion provider plugins for prompt arguments**](prompts/practice-completion-provider-plugin-contract.md) — PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none.
### #resources
- Open [**Resource template provider plugin contract and registration**](resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
- Open [**mcp_server.resource_providers config object**](resources/map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**McpServerFactory::registerResourceProviders() flow**](factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
### #tools
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](tools/practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.
