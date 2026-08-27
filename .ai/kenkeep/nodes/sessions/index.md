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
- Open [**SessionStoreFactory builds one SharedTempStore session store per server**](map-shared-tempstore-session-store.md) to learn about: SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over the mcp_sessions.<server id> collection; no shared session store service exists. #sessions #storage #tempstore #sdk #factory

## By topic

### #sessions
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
- Open [**The SDK serializes requests per Mcp-Session-Id with a Drupal lock**](../http/map-session-lock-per-mcp-session-id.md) — McpServerFactory passes LockBackendSessionLock to Builder::setSessionLock(); the SDK holds lock 'mcp_session:<sha256 of session id>' per session write and answers 503 on timeout.
### #configuration
- Open [**mcp_server.settings keys and which ones are read**](../architecture/map-mcp-server-settings-config.md) — default_server is the only key: it names the mcp_server entity DefaultServerResolver answers with at the base path, is nullable, and is cleared or repointed by McpServer's lifecycle hooks.
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**McpServer config entity is a tool profile, not an access boundary**](../architecture/map-mcp-server-entity.md) — The mcp_server config entity names a tool set (null = every enabled tool, list = allowlist) plus handshake metadata; one entity per server profile.
### #cron
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #factory
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**McpServerFactory builds a Server from an McpServer entity**](../factory/map-mcp-server-factory.md) — McpServerFactory::create(McpServer) builds a fresh SDK Server per request from one server entity chosen by the caller; exposedTools() decides the tool set for both the build and drush mcp:tools.
- Open [**SessionStoreFactory builds one SharedTempStore session store per server**](map-shared-tempstore-session-store.md) — SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over the mcp_sessions.<server id> collection; no shared session store service exists.
### #gc
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #sdk
- Open [**Prompt registration via McpServerFactory**](../prompts/map-prompt-registration-flow.md) — McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and registers each through the SDK Builder::add() API.
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Client gateway surface for tools: execute() argument and ClientGatewayAwareInterface**](../tools/map-client-gateway-tool-surface.md) — Tool plugins get the SDK ClientGateway as the second execute() argument; ClientGatewayAwareInterface hands it to code behind a tool, such as the bridge. McpToolSamplingTrait is gone.
### #storage
- Open [**SessionStoreFactory builds one SharedTempStore session store per server**](map-shared-tempstore-session-store.md) — SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over the mcp_sessions.<server id> collection; no shared session store service exists.
- Open [**mcp_server.resource_providers config object**](../resources/map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
### #tempstore
- Open [**SessionStoreFactory builds one SharedTempStore session store per server**](map-shared-tempstore-session-store.md) — SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over the mcp_sessions.<server id> collection; no shared session store service exists.
### #ttl
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.