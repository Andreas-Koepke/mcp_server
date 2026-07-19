# kenkeep Index: auth

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) to learn about: Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException. #auth #events #extension
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) to learn about: Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response. #auth #errors #http #exceptions

## Components (what exists)
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) to learn about: Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny. #auth #events #tools #extension-point
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) to learn about: Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this. #auth #oauth2 #jsonrpc #headers

## By topic

### #auth
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #events
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
### #errors
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #exceptions
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #extension
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
### #extension-point
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
### #headers
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) — Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this.
### #http
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](../http/practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](../http/practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](../http/map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #jsonrpc
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) — Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this.
### #oauth2
- Open [**WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only**](map-auth-error-www-authenticate-header.md) — Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2 companion project; core does not do this.
### #tools
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](../tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](../tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.
- Open [**Use the typed ToolDefinition, not a parallel registration DTO**](../tools/practice-use-typed-tooldefinition-not-dto.md) — Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not reintroduce ToolRegistration or parseToolId helpers.