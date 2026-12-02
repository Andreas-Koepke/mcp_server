# kenkeep Index: prompts

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](practice-completion-provider-plugin-contract.md) to learn about: ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources. #prompts #resources #completion #plugins
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) to learn about: Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion. #prompts #admin-ui #companion-project
- Open [**Reject invalid completion values with PromptGetException**](practice-reject-invalid-completion-values-with-promptgetexception.md) to learn about: PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603. #prompts #validation #sdk #errors
- Open [**Validate completion values for correctness, not prompt-injection defense**](practice-validate-completion-values-for-correctness-not-prompt-injection-defense.md) to learn about: Completion-provider validation enforces allowed argument values for data integrity; it is not a prompt-injection security control. #prompts #security #validation #completion

## Components (what exists)
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) to learn about: PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates. #prompts #handler #sdk #substitution #validation
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) to learn about: McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable. #prompts #resources #completion #registration
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) to learn about: McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API. #prompts #sdk #registration #factory
- Open [**{{ name }} placeholders are a module convention, not MCP spec**](map-name-placeholders-are-a-module-convention-not-mcp-spec.md) to learn about: MCP defines prompt arguments and composed messages but no placeholder syntax; {{ name }} is this module's template format. #prompts #mcp #spec #templates
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) to learn about: Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status. #prompts #config-entity #schema

## By topic

### #prompts
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**Reject invalid completion values with PromptGetException**](practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #completion
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #sdk
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Reject invalid completion values with PromptGetException**](practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #validation
- Open [**Reject invalid completion values with PromptGetException**](practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](../mcp/map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
### #registration
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**McpServerFactory::registerResourceProviders() flow**](../factory/map-resource-providers-registration-flow.md) — Factory reads config, filters enabled plugins, calls getResources(), and registers each URI with a handler that enforces checkAccess().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #resources
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**How completion providers reach the SDK at registration**](map-completion-provider-wiring.md) — McpServerFactory resolves completion_providers declarations and wires them into Builder::add() and PromptConfigHandler for the same argument or URI variable.
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #admin-ui
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) — Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion.
### #companion-project
- Open [**Core ships no admin UI for prompts; companion project owns CRUD**](practice-prompt-admin-ui-lives-in-companion.md) — Manage McpPromptConfig via config import in core; CRUD forms and the administer permission live in the admin UI companion.
### #config-entity
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) — Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status.
### #errors
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](../auth/practice-auth-error-http-status-mapping.md) — Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes.
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Reject invalid completion values with PromptGetException**](practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #factory
- Open [**Prompt registration via McpServerFactory**](map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory builds a Server from an McpServer entity**](../factory/map-mcp-server-factory.md) — McpServerFactory::create(McpServer) builds a fresh SDK Server per request from one server entity chosen by the caller; exposedTools() decides the tool set for both the build and drush mcp:tools.
- Open [**SessionStoreFactory builds one SharedTempStore session store per server**](../sessions/map-shared-tempstore-session-store.md) — SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over the mcp_sessions.<server id> collection; no shared session store service exists.
### #handler
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
### #mcp
- Open [**MCP NameValidator rejects ':' in tool, prompt, and resource names**](../mcp/map-mcp-name-validator.md) — \`Mcp\\Capability\\Tool\\NameValidator\` from mcp/sdk validates wire names and rejects the ':' character.
- Open [**Use '.' as derivative ID separator for wire-exposed plugin managers**](../mcp/practice-derivative-id-dot-separator.md) — mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery for plugin managers whose IDs become MCP wire names.
- Open [**{{ name }} placeholders are a module convention, not MCP spec**](map-name-placeholders-are-a-module-convention-not-mcp-spec.md) — MCP defines prompt arguments and composed messages but no placeholder syntax; {{ name }} is this module's template format.
### #plugins
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #schema
- Open [**McpPromptConfig entity fields and structure**](map-mcp-prompt-config-entity-shape.md) — Config entity at src/Entity/McpPromptConfig.php holds id, label, optional title/description, arguments, messages, status.
### #security
- Open [**Never use eval() or generate code strings at runtime**](../policy/practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
- Open [**Validate completion values for correctness, not prompt-injection defense**](practice-validate-completion-values-for-correctness-not-prompt-injection-defense.md) — Completion-provider validation enforces allowed argument values for data integrity; it is not a prompt-injection security control.
### #spec
- Open [**{{ name }} placeholders are a module convention, not MCP spec**](map-name-placeholders-are-a-module-convention-not-mcp-spec.md) — MCP defines prompt arguments and composed messages but no placeholder syntax; {{ name }} is this module's template format.
### #substitution
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
### #templates
- Open [**{{ name }} placeholders are a module convention, not MCP spec**](map-name-placeholders-are-a-module-convention-not-mcp-spec.md) — MCP defines prompt arguments and composed messages but no placeholder syntax; {{ name }} is this module's template format.