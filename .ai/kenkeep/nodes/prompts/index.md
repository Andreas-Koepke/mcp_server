---
schema_version: 2
nodes_hash: 'sha256:72410079847f8309bfd2ef4ae1a77664894c9b1771f5d8254daaaff95d902682'
node_count: 6
summary: >-
  MCP prompt config entities, registration, and argument completion; read when
  working with prompts or prompt arguments
---
# kenkeep Index: prompts

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Completion provider plugins for prompt arguments**](practice-completion-provider-plugin-contract.md) to learn about: PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none. #prompts #completion #plugins
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) to learn about: Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion. #prompts #admin-ui #companion-project

## Components (what exists)
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) to learn about: McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add(). #prompts #completion #registration
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) to learn about: Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status. #prompts #config-entity #schema
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) to learn about: McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API. #prompts #sdk #registration #factory
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) to learn about: PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt. #prompts #handler #sdk

## By topic

### #prompts
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Completion provider plugins for prompt arguments**](practice-completion-provider-plugin-contract.md) — PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none.
### #completion
- Open [**Completion provider plugins for prompt arguments**](practice-completion-provider-plugin-contract.md) — PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none.
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
### #registration
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
### #sdk
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
### #admin-ui
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) — Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion.
### #companion-project
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) — Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion.
### #config-entity
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) — Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status.
### #factory
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**McpServerFactory builds per-request Server instances**](../factory/map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #handler
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
### #plugins
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Core MCP tool authoring surface**](../tools/map-tool-authoring-surface.md) — Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
### #schema
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) — Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status.
