---
schema_version: 2
nodes_hash: 'sha256:5375d64ebafaee50f55b7a57364c5266baf76537324cd2526bc71952b1607aa0'
node_count: 52
---
# kenkeep Index

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Apply exactly one scoped label per scope on issues**](practice-scoped-issue-labels.md) to learn about: Drupal.org migrated metadata to GitLab scoped labels; transition issues with glab issue edit --label/--unlabel. #gitlab #workflow #labels #issues
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) to learn about: One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods. #testing #performance #functional
- Open [**Completion provider plugins for prompt arguments**](practice-completion-provider-plugin-contract.md) to learn about: PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none. #prompts #completion #plugins
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) to learn about: Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion. #prompts #admin-ui #companion-project
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) to learn about: Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out. #resources #cache #dto
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) to learn about: Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields. #tools #derivers #tool-definition
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) to learn about: Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations. #policy #release #compatibility
- Open [**Follow the module's PHP code style conventions**](practice-code-style.md) to learn about: Strict types, final classes, readonly promotion, guard clauses, full type hints, why-not-what comments. #code-style #php #conventions
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) to learn about: The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access. #permissions #http #breaking-change
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) to learn about: Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException. #auth #events #extension
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) to learn about: getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent(). #resources #performance #practice
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) to learn about: Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response. #auth #errors #http #exceptions
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) to learn about: Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation. #security #mcp-sdk #policy
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) to learn about: Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s. #http #cors #middleware #transport
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) to learn about: Standard commands all run from /var/www/html and point vendor tools at the module path. #tooling #testing #workflow
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) to learn about: Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op. #sessions #cron #gc
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) to learn about: Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable. #sessions #ttl #configuration
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) to learn about: If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here. #testing #philosophy #scope
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) to learn about: The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly. #tools #derivers #plugin-definition
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) to learn about: mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names. #plugins #derivatives #naming #mcp
- Open [**Use GitLab-native cross-reference syntax in this project**](practice-cross-reference-syntax.md) to learn about: Use #123 / !45 inside the project; full URLs across hosts; never the legacy \[#123\] form in GitLab. #gitlab #conventions #references
- Open [**Use glab (not drupalorg-cli) for mcp_server issues**](practice-use-glab-not-drupalorg-cli.md) to learn about: This module's issues live on GitLab; fetch and edit them with the glab CLI. #tooling #gitlab #workflow
- Open [**Use the 50/72 conventional commit format with a By: byline**](practice-commit-message-format.md) to learn about: Subject like \`feat: #1234 Short summary\`, wrapped body, credit byline \`By: <handle>\`. #git #conventions #commits
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) to learn about: Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers. #tools #convention #definition
- Open [**Validate tool wire names against MCP NameValidator regex**](practice-tool-wire-name-validation.md) to learn about: Registration enforces \`^\[a-zA-Z0-9_.\\-\]{1,64}$\` per MCP spec; bad names are skipped with a warning, not fatal. #tools #validation #mcp-protocol

## Components (what exists)
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) to learn about: #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns. #tools #attribute #definition #derivatives
- Open [**Client sampling surface for tools: ClientGatewayAwareInterface + McpToolSamplingTrait**](map-client-sampling-tool-surface.md) to learn about: Tools that ask the AI client to generate text implement ClientGatewayAwareInterface and use McpToolSamplingTrait. #sdk #tools #sampling #client-gateway
- Open [**Core MCP tool authoring surface**](map-tool-authoring-surface.md) to learn about: Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild. #tools #plugins #authoring
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) to learn about: Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path. #capabilities #build #tools #prompts #resources
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) to learn about: McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add(). #prompts #completion #registration
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) to learn about: Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT. #http #stdio #controller #drush
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) to learn about: \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character. #mcp #sdk #validation #naming
- Open [**mcp_server companion projects**](map-companion-projects.md) to learn about: Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples. #companions #architecture #scope
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) to learn about: Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk. #scope #architecture #dependencies
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) to learn about: Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration. #resources #config #storage
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) to learn about: Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status. #prompts #config-entity #schema
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) to learn about: McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared. #sdk #server #factory #lifecycle
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) to learn about: The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities. #factory #plugin-managers #di
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) to learn about: Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess(). #resources #factory #registration
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) to learn about: McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API. #prompts #sdk #registration #factory
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) to learn about: PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt. #prompts #handler #sdk
- Open [**references/ documentation branches by concern**](map-references-doc-tree.md) to learn about: Topical index of references/ subtrees: sdk, tools, prompts, resources, auth, notifications. #docs #navigation #references
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) to learn about: ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory. #resources #plugins #registration #config
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) to learn about: Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent(). #resources #plugins #interface
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) to learn about: Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch. #sdk #handlers #architecture #bridge
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) to learn about: SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection. #sessions #storage #tempstore #sdk
- Open [**Tool dispatch flow: tools/call to plugin execute()**](map-tool-dispatch-flow.md) to learn about: tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler. #sdk #tools #dispatch #architecture
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](map-tool-plugin-discovery.md) to learn about: Tool plugins live under Plugin\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools. #tools #plugins #discovery #attributes
- Open [**Tool registration flow: McpServerFactory::registerTools()**](map-tool-registration-flow.md) to learn about: How the factory walks typed ToolDefinitions and registers each plugin as the SDK's RuntimeToolHandlerInterface. #tools #registration #mcp-server-factory #wiring
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) to learn about: Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny. #auth #events #tools #extension-point
- Open [**ToolPluginInterface and ToolPluginBase contract**](map-tool-plugin-interface-and-base.md) to learn about: ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO. #tools #interface #base-class #sdk
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) to learn about: Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this. #auth #oauth2 #jsonrpc #headers

## By topic

### #tools
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.
### #sdk
- Open [**Tool dispatch flow: tools/call to plugin execute()**](map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
### #prompts
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Completion provider plugins for prompt arguments**](practice-completion-provider-plugin-contract.md) — PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none.
### #resources
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
### #plugins
- Open [**Core MCP tool authoring surface**](map-tool-authoring-surface.md) — Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild.
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
### #registration
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
### #architecture
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #auth
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #factory
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory::registerResourceProviders() flow**](map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #http
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #conventions
- Open [**Follow the module's PHP code style conventions**](practice-code-style.md) — Strict types, final classes, readonly promotion, guard clauses, full type hints, why-not-what comments.
- Open [**Use GitLab-native cross-reference syntax in this project**](practice-cross-reference-syntax.md) — Use #123 / !45 inside the project; full URLs across hosts; never the legacy \[#123\] form in GitLab.
- Open [**Use the 50/72 conventional commit format with a By: byline**](practice-commit-message-format.md) — Subject like \`feat: #1234 Short summary\`, wrapped body, credit byline \`By: <handle>\`.
### #gitlab
- Open [**Use glab (not drupalorg-cli) for mcp_server issues**](practice-use-glab-not-drupalorg-cli.md) — This module's issues live on GitLab; fetch and edit them with the glab CLI.
- Open [**Apply exactly one scoped label per scope on issues**](practice-scoped-issue-labels.md) — Drupal.org migrated metadata to GitLab scoped labels; transition issues with glab issue edit --label/--unlabel.
- Open [**Use GitLab-native cross-reference syntax in this project**](practice-cross-reference-syntax.md) — Use #123 / !45 inside the project; full URLs across hosts; never the legacy \[#123\] form in GitLab.
### #scope
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #sessions
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #testing
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) — Standard commands all run from /var/www/html and point vendor tools at the module path.
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #workflow
- Open [**Use glab (not drupalorg-cli) for mcp_server issues**](practice-use-glab-not-drupalorg-cli.md) — This module's issues live on GitLab; fetch and edit them with the glab CLI.
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) — Standard commands all run from /var/www/html and point vendor tools at the module path.
- Open [**Apply exactly one scoped label per scope on issues**](practice-scoped-issue-labels.md) — Drupal.org migrated metadata to GitLab scoped labels; transition issues with glab issue edit --label/--unlabel.
### #completion
- Open [**Completion provider plugins for prompt arguments**](practice-completion-provider-plugin-contract.md) — PromptArgumentCompletionProvider plugins implement getCompletions() and are configurable; core ships none.
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpPromptConfig stores completion_providers per argument; McpServerFactory passes them keyed by arg name to Builder::add().
### #config
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**Resource template provider plugin contract and registration**](map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + #\[ResourceTemplateProvider\] attribute, config-driven enablement, registered via McpServerFactory.
### #definition
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.
### #derivatives
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #derivers
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
### #events
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
### #interface
- Open [**ResourceProviderInterface: concrete-URI plugins**](map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**ToolPluginInterface and ToolPluginBase contract**](map-tool-plugin-interface-and-base.md) — ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO.
### #mcp
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #naming
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
### #performance
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) — getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent().
### #policy
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) — Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations.
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #references
- Open [**references/ documentation branches by concern**](map-references-doc-tree.md) — Topical index of references/ subtrees: sdk, tools, prompts, resources, auth, notifications.
- Open [**Use GitLab-native cross-reference syntax in this project**](practice-cross-reference-syntax.md) — Use #123 / !45 inside the project; full URLs across hosts; never the legacy \[#123\] form in GitLab.
### #storage
- Open [**mcp_server.resource_providers config object**](map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #tooling
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) — Standard commands all run from /var/www/html and point vendor tools at the module path.
- Open [**Use glab (not drupalorg-cli) for mcp_server issues**](practice-use-glab-not-drupalorg-cli.md) — This module's issues live on GitLab; fetch and edit them with the glab CLI.
### #validation
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Validate tool wire names against MCP NameValidator regex**](practice-tool-wire-name-validation.md) — Registration enforces \`^\[a-zA-Z0-9_.\\-\]{1,64}$\` per MCP spec; bad names are skipped with a warning, not fatal.
### #admin-ui
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) — Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion.
### #attribute
- Open [**#\[Tool\] attribute and runtime ToolDefinition split**](map-tool-attribute-and-tooldefinition.md) — #\[Tool\] is a pure authoring surface; its get() builds a final ToolDefinition (DerivablePluginDefinitionInterface) the manager returns.
### #attributes
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](map-tool-plugin-discovery.md) — Tool plugins live under Plugin\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
### #authoring
- Open [**Core MCP tool authoring surface**](map-tool-authoring-surface.md) — Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the #\[Tool\] attribute; discovered automatically on cache rebuild.
### #base-class
- Open [**ToolPluginInterface and ToolPluginBase contract**](map-tool-plugin-interface-and-base.md) — ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads metadata from the typed pluginDefinition — no parallel DTO.
### #breaking-change
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #bridge
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #build
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #cache
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
### #capabilities
- Open [**Four capability types registered during server build**](map-capability-registration-phases.md) — Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path.
### #client-gateway
- Open [**Client sampling surface for tools: ClientGatewayAwareInterface + McpToolSamplingTrait**](map-client-sampling-tool-surface.md) — Tools that ask the AI client to generate text implement ClientGatewayAwareInterface and use McpToolSamplingTrait.
### #code-style
- Open [**Follow the module's PHP code style conventions**](practice-code-style.md) — Strict types, final classes, readonly promotion, guard clauses, full type hints, why-not-what comments.
### #commits
- Open [**Use the 50/72 conventional commit format with a By: byline**](practice-commit-message-format.md) — Subject like \`feat: #1234 Short summary\`, wrapped body, credit byline \`By: <handle>\`.
### #companion-project
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) — Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion.
### #companions
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
### #compatibility
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) — Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations.
### #config-entity
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) — Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status.
### #configuration
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
### #controller
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #convention
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.
### #cors
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #cron
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #dependencies
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
### #di
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #discovery
- Open [**Tool plugin discovery via #\[Tool\] attribute and ToolPluginManager**](map-tool-plugin-discovery.md) — Tool plugins live under Plugin\\Tool, discovered by ToolPluginManager via #\[Tool\] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
### #dispatch
- Open [**Tool dispatch flow: tools/call to plugin execute()**](map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
### #docs
- Open [**references/ documentation branches by concern**](map-references-doc-tree.md) — Topical index of references/ subtrees: sdk, tools, prompts, resources, auth, notifications.
### #drush
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #dto
- Open [**Declare resource cacheability via CacheableResourceContent**](practice-cacheable-resource-content-dto.md) — Return CacheableResourceContent from getResourceContent(); attach CacheableMetadata for variance or max-age 0 to opt out.
### #errors
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #exceptions
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #extension
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
### #extension-point
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
### #functional
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
### #gc
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #git
- Open [**Use the 50/72 conventional commit format with a By: byline**](practice-commit-message-format.md) — Subject like \`feat: #1234 Short summary\`, wrapped body, credit byline \`By: <handle>\`.
### #handler
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
### #handlers
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #headers
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) — Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this.
### #issues
- Open [**Apply exactly one scoped label per scope on issues**](practice-scoped-issue-labels.md) — Drupal.org migrated metadata to GitLab scoped labels; transition issues with glab issue edit --label/--unlabel.
### #jsonrpc
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) — Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this.
### #labels
- Open [**Apply exactly one scoped label per scope on issues**](practice-scoped-issue-labels.md) — Drupal.org migrated metadata to GitLab scoped labels; transition issues with glab issue edit --label/--unlabel.
### #lifecycle
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #mcp-protocol
- Open [**Validate tool wire names against MCP NameValidator regex**](practice-tool-wire-name-validation.md) — Registration enforces \`^\[a-zA-Z0-9_.\\-\]{1,64}$\` per MCP spec; bad names are skipped with a warning, not fatal.
### #mcp-sdk
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #mcp-server-factory
- Open [**Tool registration flow: McpServerFactory::registerTools()**](map-tool-registration-flow.md) — How the factory walks typed ToolDefinitions and registers each plugin as the SDK's RuntimeToolHandlerInterface.
### #middleware
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #navigation
- Open [**references/ documentation branches by concern**](map-references-doc-tree.md) — Topical index of references/ subtrees: sdk, tools, prompts, resources, auth, notifications.
### #oauth2
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) — Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this.
### #permissions
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #philosophy
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #php
- Open [**Follow the module's PHP code style conventions**](practice-code-style.md) — Strict types, final classes, readonly promotion, guard clauses, full type hints, why-not-what comments.
### #plugin-definition
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
### #plugin-managers
- Open [**McpServerFactory injects plugin managers directly**](map-factory-plugin-manager-dependencies.md) — The factory depends on plugin managers without intermediate bridge services, plus EntityTypeManager for prompt entities.
### #practice
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](practice-keep-getresources-cheap.md) — getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent().
### #release
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) — Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations.
### #sampling
- Open [**Client sampling surface for tools: ClientGatewayAwareInterface + McpToolSamplingTrait**](map-client-sampling-tool-surface.md) — Tools that ask the AI client to generate text implement ClientGatewayAwareInterface and use McpToolSamplingTrait.
### #schema
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) — Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status.
### #security
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #server
- Open [**McpServerFactory builds per-request Server instances**](map-mcp-server-factory.md) — McpServerFactory::create() uses the SDK builder to construct a fresh Server per request; the factory itself is shared.
### #stdio
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #tempstore
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #tool-definition
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
### #transport
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #ttl
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
### #wiring
- Open [**Tool registration flow: McpServerFactory::registerTools()**](map-tool-registration-flow.md) — How the factory walks typed ToolDefinitions and registers each plugin as the SDK's RuntimeToolHandlerInterface.
