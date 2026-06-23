---
schema_version: 2
nodes_hash: 'sha256:e1fea1efeddbd7f3fa1ae823d131ff3d07638b192ae6f7eeb02d9ffca33e8701'
node_count: 5
summary: >-
  MCP resource providers, templates, and cacheability; read when adding or
  changing resource providers
---
# kenkeep Index: resources

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) to learn about: Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out. #resources #cache #dto
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) to learn about: getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent(). #resources #performance #practice

## Components (what exists)
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) to learn about: Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration. #resources #config #storage
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) to learn about: ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory. #resources #plugins #registration #config
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) to learn about: Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent(). #resources #plugins #interface

## By topic

### #resources
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
### #config
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
### #plugins
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Core MCP tool authoring surface**](../tools/map-tool-authoring-surface.md) — Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild.
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
### #cache
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
### #dto
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
### #interface
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**ToolPluginInterface and ToolPluginBase contract**](../tools/map-tool-plugin-interface-and-base.md) — ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO.
### #performance
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](../testing/practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) — getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent().
### #practice
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) — getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent().
### #registration
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
### #storage
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](../sessions/map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
