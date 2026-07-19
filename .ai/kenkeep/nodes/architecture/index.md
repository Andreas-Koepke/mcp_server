# kenkeep Index: architecture

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
_None yet._

## Components (what exists)
- Open [**mcp_server companion projects**](map-companion-projects.md) to learn about: Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples. #companions #architecture #scope
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) to learn about: Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk. #scope #architecture #dependencies
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) to learn about: The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions(). #completion #ui #companion #admin
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) to learn about: Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch. #sdk #handlers #architecture #bridge

## By topic

### #architecture
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #scope
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**Test what the module does, not what the framework does**](../testing/practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #admin
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) — The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions().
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
### #dependencies
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
### #handlers
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #sdk
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
### #ui
- Open [**mcp_server_ui prompt form lists all completion provider definitions**](map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions.md) — The Admin UI companion PluginSelectionFormTrait builds completion-provider checkboxes from ArgumentCompletionProviderManager::getDefinitions().