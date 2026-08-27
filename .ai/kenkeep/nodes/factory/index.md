# kenkeep Index: factory

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Register SDK-attribute tool directories via addDiscovery method calls**](practice-add-discovery-for-sdk-attribute-tools.md) to learn about: Modules call addMethodCall('addDiscovery', \[basePath, scanDirs\]) on mcp_server.server.factory to scan for SDK-attribute capabilities. #factory #discovery #extension-point #container #sdk

## Components (what exists)
- Open [**McpServerFactory builds a Server from an McpServer entity**](map-mcp-server-factory.md) to learn about: McpServerFactory::create(McpServer) builds a fresh SDK Server per request from one server entity chosen by the caller; exposedTools() decides the tool set for both the build and drush mcp:tools. #sdk #server #factory #lifecycle
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) to learn about: Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path. #capabilities #build #tools #prompts #resources
- Open [**DrupalDiscoveryCache adapts cache.discovery to PSR-16**](map-discovery-cache-adapter.md) to learn about: A deliberately partial PSR-16 implementation over the cache.discovery bin; the multi-item methods throw BadMethodCallException. #cache #discovery #psr-16 #sdk
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) to learn about: The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities. #factory #plugin-managers #di
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) to learn about: Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess(). #resources #factory #registration

## By topic

### #factory
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory builds a Server from an McpServer entity**](map-mcp-server-factory.md) — McpServerFactory::create(McpServer) builds a fresh SDK Server per request from one server entity chosen by the caller; exposedTools() decides the tool set for both the build and drush mcp:tools.
- Open [**SessionStoreFactory builds one SharedTempStore session store per server**](../sessions/map-shared-tempstore-session-store.md) — SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over the mcp_sessions.<server id> collection; no shared session store service exists.
### #sdk
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #discovery
- Open [**DrupalDiscoveryCache adapts cache.discovery to PSR-16**](map-discovery-cache-adapter.md) — A deliberately partial PSR-16 implementation over the cache.discovery bin; the multi-item methods throw BadMethodCallException.
- Open [**Register SDK-attribute tool directories via addDiscovery method calls**](practice-add-discovery-for-sdk-attribute-tools.md) — Modules call addMethodCall('addDiscovery', \[basePath, scanDirs\]) on mcp_server.server.factory to scan for SDK-attribute capabilities.
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](../tools/map-tool-plugin-discovery.md) — Tool plugins live under Plugin\\mcp_server\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
### #resources
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #build
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #cache
- Open [**Declare resource cacheability via CacheableResourceContent**](../resources/practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
- Open [**ResourceContentCache stores content in core's variation cache**](../resources/map-resource-content-cache-strategy.md) — Content is keyed by URI in core's VariationCache, with the access result as initial cacheability, so each caller gets their own variation. Access is never cached.
- Open [**DrupalDiscoveryCache adapts cache.discovery to PSR-16**](map-discovery-cache-adapter.md) — A deliberately partial PSR-16 implementation over the cache.discovery bin; the multi-item methods throw BadMethodCallException.
### #capabilities
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #container
- Open [**McpCorsConfigPass widens Drupal's cors.config for MCP clients**](../http/map-cors-compiler-pass.md) — A compiler pass registered by McpServerServiceProvider adds MCP methods and headers to the cors.config container parameter.
- Open [**Register SDK-attribute tool directories via addDiscovery method calls**](practice-add-discovery-for-sdk-attribute-tools.md) — Modules call addMethodCall('addDiscovery', \[basePath, scanDirs\]) on mcp_server.server.factory to scan for SDK-attribute capabilities.
### #di
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #extension-point
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**ChainServerResolver picks the server answering at the base path**](../http/map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**Notification provider plugin type ships as contract only**](../notifications/map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
### #lifecycle
- Open [**McpServerFactory builds a Server from an McpServer entity**](map-mcp-server-factory.md) — McpServerFactory::create(McpServer) builds a fresh SDK Server per request from one server entity chosen by the caller; exposedTools() decides the tool set for both the build and drush mcp:tools.
### #plugin-managers
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #prompts
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #psr-16
- Open [**DrupalDiscoveryCache adapts cache.discovery to PSR-16**](map-discovery-cache-adapter.md) — A deliberately partial PSR-16 implementation over the cache.discovery bin; the multi-item methods throw BadMethodCallException.
### #registration
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #server
- Open [**McpServerFactory builds a Server from an McpServer entity**](map-mcp-server-factory.md) — McpServerFactory::create(McpServer) builds a fresh SDK Server per request from one server entity chosen by the caller; exposedTools() decides the tool set for both the build and drush mcp:tools.
### #tools
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](../tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](../tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.