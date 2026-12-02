# kenkeep Index: architecture

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Log through mcp_server.context_logger to keep context values in watchdog**](practice-log-context-via-mcp-context-logger.md) to learn about: McpContextLogger appends key="@mcp_key" suffixes so unreferenced context values survive into dblog; the suffix format is load-bearing. Payloads stay out unless the mcp_server.log_payloads parameter is true. #logging #watchdog #psr-3 #debugging

## Components (what exists)
- Open [**McpServer config entity is a tool profile, not an access boundary**](map-mcp-server-entity.md) to learn about: The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile. #entity #configuration #servers #tools
- Open [**mcp_server.settings keys and which ones are read**](map-mcp-server-settings-config.md) to learn about: default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks. #configuration #settings #resolver
- Open [**mcp_server companion projects**](map-companion-projects.md) to learn about: Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples. #companions #architecture #scope
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) to learn about: Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk. #scope #architecture #dependencies
- Open [**hook_mcp_server_instructions_alter is the module's only hook**](map-server-instructions-alter-hook.md) to learn about: Modules refine the initialize-handshake instructions per server via hook_mcp_server_instructions_alter(&$instructions, McpServer $server); empty or NULL omits the field. #hooks #api #instructions #handshake #extension-point
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) to learn about: The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions(). #completion #ui #companion #admin
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](map-platform-requirements.md) to learn about: Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport. #requirements #php #drupal #drush #install
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) to learn about: Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch. #sdk #handlers #architecture #bridge

## By topic

### #architecture
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
### #configuration
- Open [**mcp_server.settings keys and which ones are read**](map-mcp-server-settings-config.md) — default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks.
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](../sessions/practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**McpServer config entity is a tool profile, not an access boundary**](map-mcp-server-entity.md) — The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile.
### #scope
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**Test what the module does, not what the framework does**](../testing/practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #admin
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) — The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions().
### #api
- Open [**hook_mcp_server_instructions_alter is the module's only hook**](map-server-instructions-alter-hook.md) — Modules refine the initialize-handshake instructions per server via hook_mcp_server_instructions_alter(&$instructions, McpServer $server); empty or NULL omits the field.
### #bridge
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #companion
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) — The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions().
### #companions
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
### #completion
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**How completion providers reach the SDK at registration**](../prompts/map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #debugging
- Open [**Log through mcp_server.context_logger to keep context values in watchdog**](practice-log-context-via-mcp-context-logger.md) — McpContextLogger appends key="@mcp_key" suffixes so unreferenced context values survive into dblog; the suffix format is load-bearing. Payloads stay out unless the mcp_server.log_payloads parameter is true.
### #dependencies
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
### #drupal
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](../http/map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #drush
- Open [**HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points**](../http/map-http-and-stdio-entrypoints.md) — McpServerController serves the resolved server at the base path and any enabled server at <base>/{id}; drush mcp:server runs the same build over STDIN/STDOUT with --server to pick one; drush mcp:tools lists the effective tool set.
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #entity
- Open [**McpServer config entity is a tool profile, not an access boundary**](map-mcp-server-entity.md) — The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile.
### #extension-point
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**ChainServerResolver picks the server answering at the base path**](../http/map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**Notification provider plugin type ships as contract only**](../notifications/map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
### #handlers
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #handshake
- Open [**hook_mcp_server_instructions_alter is the module's only hook**](map-server-instructions-alter-hook.md) — Modules refine the initialize-handshake instructions per server via hook_mcp_server_instructions_alter(&$instructions, McpServer $server); empty or NULL omits the field.
### #hooks
- Open [**hook_mcp_server_instructions_alter is the module's only hook**](map-server-instructions-alter-hook.md) — Modules refine the initialize-handshake instructions per server via hook_mcp_server_instructions_alter(&$instructions, McpServer $server); empty or NULL omits the field.
### #install
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #instructions
- Open [**hook_mcp_server_instructions_alter is the module's only hook**](map-server-instructions-alter-hook.md) — Modules refine the initialize-handshake instructions per server via hook_mcp_server_instructions_alter(&$instructions, McpServer $server); empty or NULL omits the field.
### #logging
- Open [**Log through mcp_server.context_logger to keep context values in watchdog**](practice-log-context-via-mcp-context-logger.md) — McpContextLogger appends key="@mcp_key" suffixes so unreferenced context values survive into dblog; the suffix format is load-bearing. Payloads stay out unless the mcp_server.log_payloads parameter is true.
### #php
- Open [**Follow the module's PHP code style conventions**](../conventions/practice-code-style.md) — Strict types, final classes, readonly promotion, guard clauses, full type hints, why-not-what comments.
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #psr-3
- Open [**Log through mcp_server.context_logger to keep context values in watchdog**](practice-log-context-via-mcp-context-logger.md) — McpContextLogger appends key="@mcp_key" suffixes so unreferenced context values survive into dblog; the suffix format is load-bearing. Payloads stay out unless the mcp_server.log_payloads parameter is true.
### #requirements
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #resolver
- Open [**ChainServerResolver picks the server answering at the base path**](../http/map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**mcp_server.settings keys and which ones are read**](map-mcp-server-settings-config.md) — default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks.
### #sdk
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #servers
- Open [**McpServer config entity is a tool profile, not an access boundary**](map-mcp-server-entity.md) — The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile.
- Open [**ChainServerResolver picks the server answering at the base path**](../http/map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
### #settings
- Open [**mcp_server.settings keys and which ones are read**](map-mcp-server-settings-config.md) — default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks.
### #tools
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](../tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](../tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
### #ui
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) — The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions().
### #watchdog
- Open [**Log through mcp_server.context_logger to keep context values in watchdog**](practice-log-context-via-mcp-context-logger.md) — McpContextLogger appends key="@mcp_key" suffixes so unreferenced context values survive into dblog; the suffix format is load-bearing. Payloads stay out unless the mcp_server.log_payloads parameter is true.