# kenkeep Index: auth

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](practice-auth-error-http-status-mapping.md) to learn about: Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes. #auth #errors #http #exceptions
- Open [**Do not use the SDK's RequestEvent for authorization**](practice-authorization-via-requestevent.md) to learn about: Core ships no auth-aware middleware. RequestEvent subscribers cannot deny a call; register a PSR-15 transport middleware instead. #auth #events #extension

## Components (what exists)
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) to learn about: McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes. #auth #oauth2 #jsonrpc #headers
- Open [**Tool-call authorization via PSR-15 transport middleware**](map-tool-authorization-extension-point.md) to learn about: Authorization runs in the HTTP transport stack ahead of SDK dispatch; a tagged PSR-15 middleware answers denials with its own response. #auth #events #tools #extension-point

## By topic

### #auth
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](practice-auth-error-http-status-mapping.md) — Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes.
- Open [**Do not use the SDK's RequestEvent for authorization**](practice-authorization-via-requestevent.md) — Core ships no auth-aware middleware. RequestEvent subscribers cannot deny a call; register a PSR-15 transport middleware instead.
### #events
- Open [**Do not use the SDK's RequestEvent for authorization**](practice-authorization-via-requestevent.md) — Core ships no auth-aware middleware. RequestEvent subscribers cannot deny a call; register a PSR-15 transport middleware instead.
- Open [**Tool-call authorization via PSR-15 transport middleware**](map-tool-authorization-extension-point.md) — Authorization runs in the HTTP transport stack ahead of SDK dispatch; a tagged PSR-15 middleware answers denials with its own response.
### #errors
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](practice-auth-error-http-status-mapping.md) — Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes.
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #exceptions
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](practice-auth-error-http-status-mapping.md) — Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes.
### #extension
- Open [**Do not use the SDK's RequestEvent for authorization**](practice-authorization-via-requestevent.md) — Core ships no auth-aware middleware. RequestEvent subscribers cannot deny a call; register a PSR-15 transport middleware instead.
### #extension-point
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**ChainServerResolver picks the server answering at the base path**](../http/map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**Notification provider plugin type ships as contract only**](../notifications/map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
### #headers
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #http
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](../http/practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**MCP routes hang off /mcp, overridable via mcp_server.base_path**](../http/map-mcp-base-path-parameter.md) — mcp_server.handle and mcp_server.handle_server default to /mcp and /mcp/{mcp_server}; McpRouteSubscriber rewrites both from the mcp_server.base_path container parameter.
### #jsonrpc
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #oauth2
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #tools
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](../tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](../tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.