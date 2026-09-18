# kenkeep Index: sessions

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) to learn about: Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable. #sessions #ttl #configuration
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) to learn about: Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op. #sessions #cron #gc

## Components (what exists)
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) to learn about: SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection. #sessions #storage #tempstore #sdk

## By topic

### #sessions
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
- Open [**Concurrent requests are serialized per Mcp-Session-Id by a Drupal lock**](../http/map-session-lock-per-mcp-session-id.md) — McpServerController acquires lock 'mcp_session:<sha256 of session id>' around the whole run, returning 503 on timeout.
### #configuration
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**mcp_server.settings keys and which ones are read**](../architecture/map-mcp-server-settings-config.md) — server_name, server_version, server_instructions and pagination_limit are consumed by McpServerFactory; the pending.* subtree is declared but unread in core.
- Open [**MCP route path is /mcp, overridable via mcp_server.base_path**](../http/map-mcp-base-path-parameter.md) — The mcp_server.handle route defaults to /mcp; McpRouteSubscriber rewrites it from the mcp_server.base_path container parameter.
### #cron
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #gc
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #sdk
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #storage
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
- Open [**mcp_server.resource_providers config object**](../resources/map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
### #tempstore
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #ttl
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.