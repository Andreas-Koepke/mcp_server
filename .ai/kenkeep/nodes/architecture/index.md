---
schema_version: 2
nodes_hash: 'sha256:670085dc5d51c300be06f194385c3d56eaaf15f24bcbdfb2ec79bad263e73de2'
node_count: 3
summary: >-
  Core scope, companion projects, and SDK handler bridge architecture; read when
  changing module boundaries or dependencies
---
# kenkeep Index: architecture

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
_None yet._

## Components (what exists)
- Open [**mcp_server companion projects**](map-companion-projects.md) to learn about: Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples. #companions #architecture #scope
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) to learn about: Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk. #scope #architecture #dependencies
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
### #bridge
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #companions
- Open [**mcp_server companion projects**](map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
### #dependencies
- Open [**mcp_server core scope and dependencies**](map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
### #handlers
- Open [**SDK handler interfaces and their module implementations**](map-sdk-handler-interface-implementations.md) — Each mcp/sdk handler interface has one bridge class in this module that adapts Drupal plugins/config to SDK dispatch.
### #sdk
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler implements PromptHandlerInterface and returns configured message templates for each registered prompt.
