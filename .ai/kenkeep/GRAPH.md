---
schema_version: 3
nodes_hash: 'sha256:e30984fe022b363ddeeed0af74155f419f6a1be93c67ad73beaf5dc63240d313'
node_count: 71
---
# kenkeep Graph

Total nodes: 71

## map-auth-error-www-authenticate-header

- **kind:** map
- **title:** Core sets WWW-Authenticate on JSON-RPC -32001 and -32002
- **path:** auth/map-auth-error-www-authenticate-header.md
- **tags:** auth, oauth2, jsonrpc, headers
- **relates_to:** map-companion-projects, map-exception-subscriber-json-rpc-rewrite

## map-capability-registration-phases

- **kind:** map
- **title:** Four capability types registered during server build
- **path:** factory/map-capability-registration-phases.md
- **tags:** capabilities, build, tools, prompts, resources

## map-client-gateway-tool-surface

- **kind:** map
- **title:** Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface
- **path:** tools/map-client-gateway-tool-surface.md
- **tags:** sdk, tools, client-gateway
- **relates_to:** map-tool-plugin-interface-and-base, map-tool-dispatch-flow

## map-companion-projects

- **kind:** map
- **title:** mcp_server companion projects
- **path:** architecture/map-companion-projects.md
- **tags:** companions, architecture, scope

## map-completion-provider-wiring

- **kind:** map
- **title:** How completion providers reach the SDK at registration
- **path:** prompts/map-completion-provider-wiring.md
- **tags:** prompts, resources, completion, registration
- **relates_to:** practice-completion-provider-plugin-contract, map-prompt-config-handler, map-resource-template-provider-plugin-surface

## map-cors-compiler-pass

- **kind:** map
- **title:** McpCorsConfigPass widens Drupal's cors.config for MCP clients
- **path:** http/map-cors-compiler-pass.md
- **tags:** http, cors, compiler-pass, container
- **relates_to:** practice-omit-sdk-cors-dns-middleware

## map-discovery-cache-adapter

- **kind:** map
- **title:** DrupalDiscoveryCache adapts cache.discovery to PSR-16
- **path:** factory/map-discovery-cache-adapter.md
- **tags:** cache, discovery, psr-16, sdk

## map-exception-subscriber-json-rpc-rewrite

- **kind:** map
- **title:** McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors
- **path:** http/map-exception-subscriber-json-rpc-rewrite.md
- **tags:** http, auth, errors, jsonrpc, event-subscriber
- **relates_to:** practice-auth-error-http-status-mapping

## map-factory-plugin-manager-dependencies

- **kind:** map
- **title:** McpServerFactory injects plugin managers directly
- **path:** factory/map-factory-plugin-manager-dependencies.md
- **tags:** factory, plugin-managers, di
- **relates_to:** map-mcp-server-factory

## map-format-json-route-requirement-blocks-sse-get-without-format-json

- **kind:** map
- **title:** _format: json route requirement blocks SSE GET without ?_format=json
- **path:** http/map-format-json-route-requirement-blocks-sse-get-without-format-json.md
- **tags:** http, routing, sse, drupal
- **relates_to:** map-http-and-stdio-entrypoints

## map-http-and-stdio-entrypoints

- **kind:** map
- **title:** HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points
- **path:** http/map-http-and-stdio-entrypoints.md
- **tags:** http, stdio, controller, drush, routing
- **relates_to:** map-server-resolver-chain, map-mcp-base-path-parameter, map-session-lock-per-mcp-session-id, practice-register-transport-middleware, map-exception-subscriber-json-rpc-rewrite, map-mcp-server-factory

## map-mcp-base-path-parameter

- **kind:** map
- **title:** MCP routes hang off /mcp, overridable via mcp_server.base_path
- **path:** http/map-mcp-base-path-parameter.md
- **tags:** http, routing, configuration, deployment
- **relates_to:** map-exception-subscriber-json-rpc-rewrite, map-http-and-stdio-entrypoints

## map-mcp-name-validator

- **kind:** map
- **title:** MCP NameValidator rejects ':' in tool, prompt, and resource names
- **path:** mcp/map-mcp-name-validator.md
- **tags:** mcp, sdk, validation, naming

## map-mcp-prompt-config-entity-shape

- **kind:** map
- **title:** McpPromptConfig entity fields and structure
- **path:** prompts/map-mcp-prompt-config-entity-shape.md
- **tags:** prompts, config-entity, schema

## map-mcp-server-core-scope

- **kind:** map
- **title:** mcp_server core scope and dependencies
- **path:** architecture/map-mcp-server-core-scope.md
- **tags:** scope, architecture, dependencies

## map-mcp-server-entity

- **kind:** map
- **title:** McpServer config entity is a tool profile, not an access boundary
- **path:** architecture/map-mcp-server-entity.md
- **tags:** entity, configuration, servers, tools
- **relates_to:** map-mcp-server-factory, map-mcp-server-settings-config

## map-mcp-server-factory

- **kind:** map
- **title:** McpServerFactory builds a Server from an McpServer entity
- **path:** factory/map-mcp-server-factory.md
- **tags:** sdk, server, factory, lifecycle
- **relates_to:** map-mcp-server-entity, map-shared-tempstore-session-store, map-server-resolver-chain, map-http-and-stdio-entrypoints

## map-mcp-server-settings-config

- **kind:** map
- **title:** mcp_server.settings keys and which ones are read
- **path:** architecture/map-mcp-server-settings-config.md
- **tags:** configuration, settings, resolver
- **relates_to:** map-mcp-server-entity, map-server-resolver-chain, practice-session-ttl-not-configurable, map-mcp-base-path-parameter

## map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions

- **kind:** map
- **title:** mcp_server_ui prompt form lists all completion provider definitions
- **path:** architecture/map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md
- **tags:** completion, ui, companion, admin
- **relates_to:** map-companion-projects, practice-completion-provider-plugin-contract, practice-prompt-admin-ui-lives-in-companion

## map-name-placeholders-are-a-module-convention-not-mcp-spec

- **kind:** map
- **title:** {{ name }} placeholders are a module convention, not MCP spec
- **path:** prompts/map-name-placeholders-are-a-module-convention-not-mcp-spec.md
- **tags:** prompts, mcp, spec, templates
- **relates_to:** map-prompt-config-handler

## map-notification-provider-contract-only

- **kind:** map
- **title:** Notification provider plugin type ships as contract only
- **path:** notifications/map-notification-provider-contract-only.md
- **tags:** notifications, plugins, unimplemented, extension-point
- **relates_to:** map-capability-registration-phases

## map-platform-requirements

- **kind:** map
- **title:** Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+
- **path:** architecture/map-platform-requirements.md
- **tags:** requirements, php, drupal, drush, install
- **relates_to:** map-mcp-server-core-scope

## map-prompt-config-handler

- **kind:** map
- **title:** PromptConfigHandler bridges config entities to SDK prompts
- **path:** prompts/map-prompt-config-handler.md
- **tags:** prompts, handler, sdk, substitution, validation
- **relates_to:** map-completion-provider-wiring, map-prompt-registration-flow

## map-prompt-registration-flow

- **kind:** map
- **title:** Prompt registration via McpServerFactory
- **path:** prompts/map-prompt-registration-flow.md
- **tags:** prompts, sdk, registration, factory

## map-resource-content-cache-strategy

- **kind:** map
- **title:** ResourceContentCache stores content in core's variation cache
- **path:** resources/map-resource-content-cache-strategy.md
- **tags:** resources, cache, variation, access
- **relates_to:** practice-cacheable-resource-content-dto

## map-resource-provider-interface

- **kind:** map
- **title:** ResourceProviderInterface: concrete-URI plugins
- **path:** resources/map-resource-provider-interface.md
- **tags:** resources, plugins, interface

## map-resource-providers-config-storage

- **kind:** map
- **title:** mcp_server.resource_providers config object
- **path:** resources/map-resource-providers-config-storage.md
- **tags:** resources, config, storage

## map-resource-providers-registration-flow

- **kind:** map
- **title:** McpServerFactory::registerResourceProviders() flow
- **path:** factory/map-resource-providers-registration-flow.md
- **tags:** resources, factory, registration

## map-resource-template-provider-plugin-surface

- **kind:** map
- **title:** Resource template provider plugin contract and registration
- **path:** resources/map-resource-template-provider-plugin-surface.md
- **tags:** resources, plugins, registration, config, completion
- **relates_to:** practice-completion-provider-plugin-contract, map-completion-provider-wiring

## map-sdk-handler-interface-implementations

- **kind:** map
- **title:** SDK handler interfaces and their module implementations
- **path:** architecture/map-sdk-handler-interface-implementations.md
- **tags:** sdk, handlers, architecture, bridge

## map-server-instructions-alter-hook

- **kind:** map
- **title:** hook_mcp_server_instructions_alter is the module's only hook
- **path:** architecture/map-server-instructions-alter-hook.md
- **tags:** hooks, api, instructions, handshake, extension-point
- **relates_to:** map-mcp-server-factory, map-mcp-server-entity

## map-server-resolver-chain

- **kind:** map
- **title:** ChainServerResolver picks the server answering at the base path
- **path:** http/map-server-resolver-chain.md
- **tags:** http, routing, resolver, extension-point, servers
- **relates_to:** map-mcp-server-factory, map-mcp-server-entity, map-mcp-server-settings-config, map-http-and-stdio-entrypoints

## map-session-lock-per-mcp-session-id

- **kind:** map
- **title:** The SDK serializes requests per Mcp-Session-Id with a Drupal lock
- **path:** http/map-session-lock-per-mcp-session-id.md
- **tags:** http, sessions, concurrency, lock
- **relates_to:** map-shared-tempstore-session-store

## map-shared-tempstore-session-store

- **kind:** map
- **title:** SessionStoreFactory builds one SharedTempStore session store per server
- **path:** sessions/map-shared-tempstore-session-store.md
- **tags:** sessions, storage, tempstore, sdk, factory
- **relates_to:** map-mcp-server-factory

## map-tool-attribute-and-tooldefinition

- **kind:** map
- **title:** #[Tool] attribute and runtime ToolDefinition split
- **path:** tools/map-tool-attribute-and-tooldefinition.md
- **tags:** tools, attribute, definition, derivatives

## map-tool-authoring-surface

- **kind:** map
- **title:** Core MCP tool authoring surface
- **path:** tools/map-tool-authoring-surface.md
- **tags:** tools, plugins, authoring

## map-tool-authorization-extension-point

- **kind:** map
- **title:** Tool-call authorization via PSR-15 transport middleware
- **path:** auth/map-tool-authorization-extension-point.md
- **tags:** auth, events, tools, extension-point

## map-tool-dispatch-flow

- **kind:** map
- **title:** Tool dispatch flow: tools/call to plugin execute()
- **path:** tools/map-tool-dispatch-flow.md
- **tags:** sdk, tools, dispatch, architecture

## map-tool-plugin-discovery

- **kind:** map
- **title:** Tool plugin discovery via #[Tool] attribute and ToolPluginManager
- **path:** tools/map-tool-plugin-discovery.md
- **tags:** tools, plugins, discovery, attributes

## map-tool-plugin-interface-and-base

- **kind:** map
- **title:** ToolPluginInterface and ToolPluginBase contract
- **path:** tools/map-tool-plugin-interface-and-base.md
- **tags:** tools, interface, base-class, sdk

## map-tool-registration-flow

- **kind:** map
- **title:** Tool registration flow: McpServerFactory::registerTools()
- **path:** tools/map-tool-registration-flow.md
- **tags:** tools, registration, mcp-server-factory, wiring

## practice-access-mcp-server-permission

- **kind:** practice
- **title:** Grant the `access mcp server` permission to MCP-consuming roles
- **path:** http/practice-access-mcp-server-permission.md
- **tags:** permissions, http, breaking-change

## practice-add-discovery-for-sdk-attribute-tools

- **kind:** practice
- **title:** Register SDK-attribute tool directories via addDiscovery method calls
- **path:** factory/practice-add-discovery-for-sdk-attribute-tools.md
- **tags:** factory, discovery, extension-point, container, sdk
- **relates_to:** map-capability-registration-phases, map-discovery-cache-adapter

## practice-auth-error-http-status-mapping

- **kind:** practice
- **title:** Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002
- **path:** auth/practice-auth-error-http-status-mapping.md
- **tags:** auth, errors, http, exceptions
- **relates_to:** map-exception-subscriber-json-rpc-rewrite

## practice-authorization-via-requestevent

- **kind:** practice
- **title:** Do not use the SDK's RequestEvent for authorization
- **path:** auth/practice-authorization-via-requestevent.md
- **tags:** auth, events, extension

## practice-build-test-commands

- **kind:** practice
- **title:** Run tests, lint, and static analysis from the Drupal docroot
- **path:** testing/practice-build-test-commands.md
- **tags:** tooling, testing, workflow

## practice-cacheable-resource-content-dto

- **kind:** practice
- **title:** Declare resource cacheability via CacheableResourceContent
- **path:** resources/practice-cacheable-resource-content-dto.md
- **tags:** resources, cache, dto

## practice-code-style

- **kind:** practice
- **title:** Follow the module's PHP code style conventions
- **path:** conventions/practice-code-style.md
- **tags:** code-style, php, conventions

## practice-commit-message-format

- **kind:** practice
- **title:** Use the 50/72 conventional commit format with a By: byline
- **path:** conventions/practice-commit-message-format.md
- **tags:** git, conventions, commits

## practice-completion-provider-plugin-contract

- **kind:** practice
- **title:** ArgumentCompletionProvider plugins for prompt and resource arguments
- **path:** prompts/practice-completion-provider-plugin-contract.md
- **tags:** prompts, resources, completion, plugins
- **relates_to:** map-completion-provider-wiring, map-resource-template-provider-plugin-surface

## practice-cross-reference-syntax

- **kind:** practice
- **title:** Use GitLab-native cross-reference syntax in this project
- **path:** gitlab/practice-cross-reference-syntax.md
- **tags:** gitlab, conventions, references

## practice-derivative-id-dot-separator

- **kind:** practice
- **title:** Use '.' as derivative ID separator for wire-exposed plugin managers
- **path:** mcp/practice-derivative-id-dot-separator.md
- **tags:** plugins, derivatives, naming, mcp

## practice-functional-test-budget

- **kind:** practice
- **title:** Cap Functional and FunctionalJavaScript tests aggressively
- **path:** testing/practice-functional-test-budget.md
- **tags:** testing, performance, functional

## practice-keep-getresources-cheap

- **kind:** practice
- **title:** Keep getResources() cheap; defer work to getResourceContent()
- **path:** resources/practice-keep-getresources-cheap.md
- **tags:** resources, performance, practice

## practice-log-context-via-mcp-context-logger

- **kind:** practice
- **title:** Log through mcp_server.context_logger to keep context values in watchdog
- **path:** architecture/practice-log-context-via-mcp-context-logger.md
- **tags:** logging, watchdog, psr-3, debugging

## practice-no-bc-layers-pre-release

- **kind:** practice
- **title:** Beta ships config update hooks but no code or API compatibility layers
- **path:** policy/practice-no-bc-layers-pre-release.md
- **tags:** policy, release, compatibility
- **relates_to:** map-mcp-server-settings-config

## practice-no-eval-or-runtime-code-strings

- **kind:** practice
- **title:** Never use eval() or generate code strings at runtime
- **path:** policy/practice-no-eval-or-runtime-code-strings.md
- **tags:** security, mcp-sdk, policy

## practice-omit-sdk-cors-dns-middleware

- **kind:** practice
- **title:** Omit SDK CORS and DNS-rebinding middleware from HTTP transport
- **path:** http/practice-omit-sdk-cors-dns-middleware.md
- **tags:** http, cors, middleware, transport
- **relates_to:** map-cors-compiler-pass, practice-register-transport-middleware

## practice-prompt-admin-ui-lives-in-companion

- **kind:** practice
- **title:** Core ships no admin UI for prompts; companion project owns CRUD
- **path:** prompts/practice-prompt-admin-ui-lives-in-companion.md
- **tags:** prompts, admin-ui, companion-project

## practice-register-transport-middleware

- **kind:** practice
- **title:** Add PSR-15 transport middleware via the mcp_server.transport_middleware tag
- **path:** http/practice-register-transport-middleware.md
- **tags:** http, middleware, transport, extension-point
- **relates_to:** practice-omit-sdk-cors-dns-middleware

## practice-reject-invalid-completion-values-with-promptgetexception

- **kind:** practice
- **title:** Reject invalid completion values with PromptGetException
- **path:** prompts/practice-reject-invalid-completion-values-with-promptgetexception.md
- **tags:** prompts, validation, sdk, errors
- **relates_to:** map-prompt-config-handler

## practice-scoped-issue-labels

- **kind:** practice
- **title:** Apply exactly one scoped label per scope on issues
- **path:** gitlab/practice-scoped-issue-labels.md
- **tags:** gitlab, workflow, labels, issues

## practice-session-gc-via-system-cron

- **kind:** practice
- **title:** Session GC piggybacks on system_cron; module adds no hook_cron
- **path:** sessions/practice-session-gc-via-system-cron.md
- **tags:** sessions, cron, gc

## practice-session-ttl-not-configurable

- **kind:** practice
- **title:** Session TTL inherits SharedTempStoreFactory default; decorate to change
- **path:** sessions/practice-session-ttl-not-configurable.md
- **tags:** sessions, ttl, configuration

## practice-test-module-not-framework

- **kind:** practice
- **title:** Test what the module does, not what the framework does
- **path:** testing/practice-test-module-not-framework.md
- **tags:** testing, philosophy, scope

## practice-tool-definition-deriver-getter

- **kind:** practice
- **title:** ToolDefinition exposes deriver via getDeriver() for typed discovery
- **path:** tools/practice-tool-definition-deriver-getter.md
- **tags:** tools, derivers, plugin-definition

## practice-tool-deriver-with-derivative

- **kind:** practice
- **title:** Derivers clone the base ToolDefinition via withDerivative()
- **path:** tools/practice-tool-deriver-with-derivative.md
- **tags:** tools, derivers, tool-definition

## practice-tool-wire-name-validation

- **kind:** practice
- **title:** Validate tool wire names against MCP NameValidator regex
- **path:** tools/practice-tool-wire-name-validation.md
- **tags:** tools, validation, mcp-protocol

## practice-use-glab-not-drupalorg-cli

- **kind:** practice
- **title:** Use glab (not drupalorg-cli) for mcp_server issues
- **path:** gitlab/practice-use-glab-not-drupalorg-cli.md
- **tags:** tooling, gitlab, workflow

## practice-use-typed-tooldefinition-not-dto

- **kind:** practice
- **title:** Use the typed ToolDefinition, not a parallel registration DTO
- **path:** tools/practice-use-typed-tooldefinition-not-dto.md
- **tags:** tools, convention, definition

## practice-validate-completion-values-for-correctness-not-prompt-injection-defense

- **kind:** practice
- **title:** Validate completion values for correctness, not prompt-injection defense
- **path:** prompts/practice-validate-completion-values-for-correctness-not-prompt-injection-defense.md
- **tags:** prompts, security, validation, completion
- **relates_to:** map-prompt-config-handler, practice-completion-provider-plugin-contract
