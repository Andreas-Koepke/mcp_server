# kenkeep Index: resources

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) to learn about: Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out. #resources #cache #dto
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) to learn about: getResources() runs when the cached resource list is missing or invalidated; do enumeration only and push content generation into getResourceContent(). #resources #performance #practice

## Components (what exists)
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) to learn about: ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations. #resources #plugins #registration #config #completion
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) to learn about: Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration. #resources #config #storage
- Open [**ResourceContentCache stores content in core's variation cache**](map-resource-content-cache-strategy.md) to learn about: Content is keyed by URI in core's VariationCache, with the access result as initial cacheability, so each caller gets their own variation. Access is never cached. #resources #cache #variation #access
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) to learn about: Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent(). #resources #plugins #interface

## By topic

### #resources
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #cache
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
- Open [**ResourceContentCache stores content in core's variation cache**](map-resource-content-cache-strategy.md) — Content is keyed by URI in core's VariationCache, with the access result as initial cacheability, so each caller gets their own variation. Access is never cached.
- Open [**DrupalDiscoveryCache adapts cache.discovery to PSR-16**](../factory/map-discovery-cache-adapter.md) — A deliberately partial PSR-16 implementation over the cache.discovery bin; the multi-item methods throw BadMethodCallException.
### #config
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
### #plugins
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #access
- Open [**ResourceContentCache stores content in core's variation cache**](map-resource-content-cache-strategy.md) — Content is keyed by URI in core's VariationCache, with the access result as initial cacheability, so each caller gets their own variation. Access is never cached.
### #completion
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #dto
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
### #interface
- Open [**ToolPluginInterface and ToolPluginBase contract**](../tools/map-tool-plugin-interface-and-base.md) — ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO.
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
### #performance
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](../testing/practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) — getResources() runs when the cached resource list is missing or invalidated; do enumeration only and push content generation into getResourceContent().
### #practice
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) — getResources() runs when the cached resource list is missing or invalidated; do enumeration only and push content generation into getResourceContent().
### #registration
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #storage
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](../sessions/map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
### #variation
- Open [**ResourceContentCache stores content in core's variation cache**](map-resource-content-cache-strategy.md) — Content is keyed by URI in core's VariationCache, with the access result as initial cacheability, so each caller gets their own variation. Access is never cached.