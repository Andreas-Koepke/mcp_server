---
schema_version: 2
nodes_hash: 'sha256:41b6197a2d900ea6a1c2a224b0a626c359494a8a49f38caf64adc8c6a239d715'
node_count: 3
summary: >-
  McpServerFactory construction and capability registration; read when changing
  server build or factory wiring
---
# kenkeep Index: factory

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
_None yet._

## Components (what exists)
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) to learn about: McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared. #sdk #server #factory #lifecycle
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) to learn about: The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities. #factory #plugin-managers #di
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) to learn about: Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess(). #resources #factory #registration

## By topic

### #factory
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #di
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #lifecycle
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #plugin-managers
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #registration
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
### #resources
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
- Open [**mcp_server.resource_providers config object**](../resources/map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
### #sdk
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
### #server
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
