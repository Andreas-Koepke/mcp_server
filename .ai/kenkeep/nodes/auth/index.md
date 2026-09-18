# kenkeep Index: auth

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) to learn about: Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response. #auth #errors #http #exceptions
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) to learn about: Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException. #auth #events #extension

## Components (what exists)
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) to learn about: McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes. #auth #oauth2 #jsonrpc #headers
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) to learn about: Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny. #auth #events #tools #extension-point

## By topic

### #auth
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDenied and McpAuthorizationDenied into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
### #events
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
### #errors
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDenied and McpAuthorizationDenied into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #exceptions
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #extension
- Open [**Implement per-call authorization via the SDK's RequestEvent**](practice-authorization-via-requestevent.md) — Core ships no auth-aware subscribers. Plug authorization in by subscribing to Mcp\\Event\\RequestEvent and throwing McpAuthorizationDeniedException.
### #extension-point
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**Notification provider plugin type ships as contract only**](../notifications/map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
- Open [**Tool-call authorization via Mcp\\Event\\RequestEvent**](map-tool-authorization-extension-point.md) — Auth runs ahead of dispatch; subscribers throw McpAuthorizationDeniedException with an HTTP status hint to deny.
### #headers
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #http
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](../http/practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #jsonrpc
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](../http/map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDenied and McpAuthorizationDenied into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #oauth2
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #tools
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
- Open [**Derivers clone the base ToolDefinition via withDerivative()**](../tools/practice-tool-deriver-with-derivative.md) — Derivers call $base->withDerivative(...) to emit per-record clones that preserve class/provider and only diverge on overridden fields.
- Open [**ToolDefinition exposes deriver via getDeriver() for typed discovery**](../tools/practice-tool-definition-deriver-getter.md) — The \`deriver\` field is private and exposed through getDeriver()/setDeriver() so DerivativeDiscoveryDecorator sees the typed definition correctly.