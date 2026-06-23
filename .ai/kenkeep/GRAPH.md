---
schema_version: 2
nodes_hash: 'sha256:549fd10ae223eed39e894d1e669e40ffbc87a212959f727f7389e3a9199c6ed9'
node_count: 52
---
# kenkeep Graph

Total nodes: 52

## map-auth-error-www-authenticate-header

- **kind:** map
- **title:** WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only
- **path:** auth/map-auth-error-www-authenticate-header.md
- **tags:** auth, oauth2, jsonrpc, headers

## map-capability-registration-phases

- **kind:** map
- **title:** Four capability types registered during server build
- **path:** map-capability-registration-phases.md
- **tags:** capabilities, build, tools, prompts, resources

## map-client-sampling-tool-surface

- **kind:** map
- **title:** Client sampling surface for tools: ClientGatewayAwareInterface + McpToolSamplingTrait
- **path:** tools/map-client-sampling-tool-surface.md
- **tags:** sdk, tools, sampling, client-gateway

## map-companion-projects

- **kind:** map
- **title:** mcp_server companion projects
- **path:** architecture/map-companion-projects.md
- **tags:** companions, architecture, scope

## map-completion-provider-wiring

- **kind:** map
- **title:** How completion providers reach the SDK at registration
- **path:** prompts/map-completion-provider-wiring.md
- **tags:** prompts, completion, registration

## map-factory-plugin-manager-dependencies

- **kind:** map
- **title:** McpServerFactory injects plugin managers directly
- **path:** factory/map-factory-plugin-manager-dependencies.md
- **tags:** factory, plugin-managers, di

## map-http-and-stdio-entrypoints

- **kind:** map
- **title:** HTTP /_mcp and STDIO drush mcp:server entry points
- **path:** http/map-http-and-stdio-entrypoints.md
- **tags:** http, stdio, controller, drush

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

## map-mcp-server-factory

- **kind:** map
- **title:** McpServerFactory builds per-request Server instances
- **path:** factory/map-mcp-server-factory.md
- **tags:** sdk, server, factory, lifecycle

## map-prompt-config-handler

- **kind:** map
- **title:** PromptConfigHandler bridges config entities to SDK prompts
- **path:** prompts/map-prompt-config-handler.md
- **tags:** prompts, handler, sdk

## map-prompt-registration-flow

- **kind:** map
- **title:** Prompt registration via McpServerFactory
- **path:** prompts/map-prompt-registration-flow.md
- **tags:** prompts, sdk, registration, factory

## map-references-doc-tree

- **kind:** map
- **title:** references/ documentation branches by concern
- **path:** references/map-references-doc-tree.md
- **tags:** docs, navigation, references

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
- **tags:** resources, plugins, registration, config

## map-sdk-handler-interface-implementations

- **kind:** map
- **title:** SDK handler interfaces and their module implementations
- **path:** architecture/map-sdk-handler-interface-implementations.md
- **tags:** sdk, handlers, architecture, bridge

## map-shared-tempstore-session-store

- **kind:** map
- **title:** SharedTempStoreSessionStore backs MCP session persistence
- **path:** sessions/map-shared-tempstore-session-store.md
- **tags:** sessions, storage, tempstore, sdk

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
- **title:** Tool-call authorization via Mcp\Event\RequestEvent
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

## practice-auth-error-http-status-mapping

- **kind:** practice
- **title:** Map auth denials to HTTP via McpAuthorizationDeniedException
- **path:** auth/practice-auth-error-http-status-mapping.md
- **tags:** auth, errors, http, exceptions

## practice-authorization-via-requestevent

- **kind:** practice
- **title:** Implement per-call authorization via the SDK's RequestEvent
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
- **title:** Completion provider plugins for prompt arguments
- **path:** prompts/practice-completion-provider-plugin-contract.md
- **tags:** prompts, completion, plugins

## practice-cross-reference-syntax

- **kind:** practice
- **title:** Use GitLab-native cross-reference syntax in this project
- **path:** references/practice-cross-reference-syntax.md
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

## practice-no-bc-layers-pre-release

- **kind:** practice
- **title:** Do not add backwards compatibility layers or migrations
- **path:** policy/practice-no-bc-layers-pre-release.md
- **tags:** policy, release, compatibility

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

## practice-prompt-admin-ui-lives-in-companion

- **kind:** practice
- **title:** Core ships no admin UI for prompts; companion project owns CRUD
- **path:** prompts/practice-prompt-admin-ui-lives-in-companion.md
- **tags:** prompts, admin-ui, companion-project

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
