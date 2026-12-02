# kenkeep Index: http

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](practice-register-transport-middleware.md) to learn about: Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport. #http #middleware #transport #extension-point
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) to learn about: Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s. #http #cors #middleware #transport
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) to learn about: The /mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access. #permissions #http #breaking-change

## Components (what exists)
- Open [**HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) to learn about: McpServerController serves the resolved server at the base path and any enabled server at <base>/{id}; drush mcp:server runs the same build over STDIN/STDOUT with --server to pick one; drush mcp:tools lists the effective tool set. #http #stdio #controller #drush #routing
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](map-exception-subscriber-json-rpc-rewrite.md) to learn about: On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate. #http #auth #errors #jsonrpc #event-subscriber
- Open [**ChainServerResolver picks the server answering at the base path**](map-server-resolver-chain.md) to learn about: Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request. #http #routing #resolver #extension-point #servers
- Open [**MCP routes hang off /mcp, overridable via mcp_server.base_path**](map-mcp-base-path-parameter.md) to learn about: mcp_server.handle and mcp_server.handle_server default to /mcp and /mcp/{mcp_server}; McpRouteSubscriber rewrites both from the mcp_server.base_path container parameter. #http #routing #configuration #deployment
- Open [**McpCorsConfigPass widens Drupal's cors.config for MCP clients**](map-cors-compiler-pass.md) to learn about: A compiler pass registered by McpServerServiceProvider adds MCP methods and headers to the cors.config container parameter. #http #cors #compiler-pass #container
- Open [**The SDK serializes requests per Mcp-Session-Id with a Drupal lock**](map-session-lock-per-mcp-session-id.md) to learn about: McpServerFactory passes LockBackendSessionLock to Builder::setSessionLock(); the SDK holds lock 'mcp_session:<sha256 of session id>' per session write and answers 503 on timeout. #http #sessions #concurrency #lock
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) to learn about: Adding _format: json to /mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended. #http #routing #sse #drupal

## By topic

### #http
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**MCP routes hang off /mcp, overridable via mcp_server.base_path**](map-mcp-base-path-parameter.md) — mcp_server.handle and mcp_server.handle_server default to /mcp and /mcp/{mcp_server}; McpRouteSubscriber rewrites both from the mcp_server.base_path container parameter.
### #routing
- Open [**MCP routes hang off /mcp, overridable via mcp_server.base_path**](map-mcp-base-path-parameter.md) — mcp_server.handle and mcp_server.handle_server default to /mcp and /mcp/{mcp_server}; McpRouteSubscriber rewrites both from the mcp_server.base_path container parameter.
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
- Open [**HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — McpServerController serves the resolved server at the base path and any enabled server at <base>/{id}; drush mcp:server runs the same build over STDIN/STDOUT with --server to pick one; drush mcp:tools lists the effective tool set.
### #cors
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
- Open [**McpCorsConfigPass widens Drupal's cors.config for MCP clients**](map-cors-compiler-pass.md) — A compiler pass registered by McpServerServiceProvider adds MCP methods and headers to the cors.config container parameter.
### #extension-point
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**ChainServerResolver picks the server answering at the base path**](map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**Notification provider plugin type ships as contract only**](../notifications/map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
### #middleware
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #transport
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #auth
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](../auth/practice-auth-error-http-status-mapping.md) — Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes.
- Open [**Do not use the SDK's RequestEvent for authorization**](../auth/practice-authorization-via-requestevent.md) — Core ships no auth-aware middleware. RequestEvent subscribers cannot deny a call; register a PSR-15 transport middleware instead.
### #breaking-change
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #compiler-pass
- Open [**McpCorsConfigPass widens Drupal's cors.config for MCP clients**](map-cors-compiler-pass.md) — A compiler pass registered by McpServerServiceProvider adds MCP methods and headers to the cors.config container parameter.
### #concurrency
- Open [**The SDK serializes requests per Mcp-Session-Id with a Drupal lock**](map-session-lock-per-mcp-session-id.md) — McpServerFactory passes LockBackendSessionLock to Builder::setSessionLock(); the SDK holds lock 'mcp_session:<sha256 of session id>' per session write and answers 503 on timeout.
### #configuration
- Open [**mcp_server.settings keys and which ones are read**](../architecture/map-mcp-server-settings-config.md) — default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks.
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](../sessions/practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**McpServer config entity is a tool profile, not an access boundary**](../architecture/map-mcp-server-entity.md) — The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile.
### #container
- Open [**McpCorsConfigPass widens Drupal's cors.config for MCP clients**](map-cors-compiler-pass.md) — A compiler pass registered by McpServerServiceProvider adds MCP methods and headers to the cors.config container parameter.
- Open [**Register SDK-attribute tool directories via addDiscovery method calls**](../factory/practice-add-discovery-for-sdk-attribute-tools.md) — Modules call addMethodCall('addDiscovery', \[basePath, scanDirs\]) on mcp_server.server.factory to scan for SDK-attribute capabilities.
### #controller
- Open [**HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — McpServerController serves the resolved server at the base path and any enabled server at <base>/{id}; drush mcp:server runs the same build over STDIN/STDOUT with --server to pick one; drush mcp:tools lists the effective tool set.
### #deployment
- Open [**MCP routes hang off /mcp, overridable via mcp_server.base_path**](map-mcp-base-path-parameter.md) — mcp_server.handle and mcp_server.handle_server default to /mcp and /mcp/{mcp_server}; McpRouteSubscriber rewrites both from the mcp_server.base_path container parameter.
### #drupal
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](../architecture/map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #drush
- Open [**HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — McpServerController serves the resolved server at the base path and any enabled server at <base>/{id}; drush mcp:server runs the same build over STDIN/STDOUT with --server to pick one; drush mcp:tools lists the effective tool set.
- Open [**Platform requirements: Drupal 10/11, PHP 8.3+, Drush 13+**](../architecture/map-platform-requirements.md) — Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 13+ is needed only for the STDIO transport.
### #errors
- Open [**Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002**](../auth/practice-auth-error-http-status-mapping.md) — Endpoint permission denials go through McpExceptionSubscriber; per-call denials are answered by transport middleware. Both share the same codes.
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
### #event-subscriber
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
### #jsonrpc
- Open [**McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors**](map-exception-subscriber-json-rpc-rewrite.md) — On the mcp_server.handle route it converts AccessDeniedHttpException into JSON-RPC -32001/-32002 with 401/403 and WWW-Authenticate.
- Open [**Core sets WWW-Authenticate on JSON-RPC -32001 and -32002**](../auth/map-auth-error-www-authenticate-header.md) — McpExceptionSubscriber emits Bearer realm on 401/-32001 and error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
### #lock
- Open [**The SDK serializes requests per Mcp-Session-Id with a Drupal lock**](map-session-lock-per-mcp-session-id.md) — McpServerFactory passes LockBackendSessionLock to Builder::setSessionLock(); the SDK holds lock 'mcp_session:<sha256 of session id>' per session write and answers 503 on timeout.
### #permissions
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #resolver
- Open [**ChainServerResolver picks the server answering at the base path**](map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**mcp_server.settings keys and which ones are read**](../architecture/map-mcp-server-settings-config.md) — default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks.
### #servers
- Open [**McpServer config entity is a tool profile, not an access boundary**](../architecture/map-mcp-server-entity.md) — The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile.
- Open [**ChainServerResolver picks the server answering at the base path**](map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
### #sessions
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](../sessions/practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](../sessions/practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
- Open [**The SDK serializes requests per Mcp-Session-Id with a Drupal lock**](map-session-lock-per-mcp-session-id.md) — McpServerFactory passes LockBackendSessionLock to Builder::setSessionLock(); the SDK holds lock 'mcp_session:<sha256 of session id>' per session write and answers 503 on timeout.
### #sse
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
### #stdio
- Open [**HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — McpServerController serves the resolved server at the base path and any enabled server at <base>/{id}; drush mcp:server runs the same build over STDIN/STDOUT with --server to pick one; drush mcp:tools lists the effective tool set.