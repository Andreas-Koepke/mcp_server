# kenkeep Index: sessions

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) to learn about: Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op. #sessions #cron #gc
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) to learn about: Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable. #sessions #ttl #configuration

## Components (what exists)
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) to learn about: SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection. #sessions #storage #tempstore #sdk

## By topic

### #sessions
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #configuration
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.
### #cron
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #gc
- Open [**Session GC piggybacks on system_cron; module adds no hook_cron**](practice-session-gc-via-system-cron.md) — Session garbage collection runs via system_cron executing keyvalue.expirable GC; the store's gc() is a no-op.
### #sdk
- Open [**Reject invalid completion values with PromptGetException**](../prompts/practice-reject-invalid-completion-values-with-promptgetexception.md) — PromptConfigHandler throws PromptGetException when a provider-backed value is not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
- Open [**Tool dispatch flow: tools/call to plugin execute()**](../tools/map-tool-dispatch-flow.md) — tools/call routes via SDK Protocol -> RequestEvent -> ReferenceHandler -> plugin->execute(); no custom request handler.
- Open [**PromptConfigHandler bridges config entities to SDK prompts**](../prompts/map-prompt-config-handler.md) — PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed arguments, and returns composed messages; the MCP SDK does not interpolate templates.
### #storage
- Open [**mcp_server.resource_providers config object**](../resources/map-resource-providers-config-storage.md) — Concrete-URI providers are listed in mcp_server.resource_providers (distinct from resource_template_providers), each with id/enabled/configuration.
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #tempstore
- Open [**SharedTempStoreSessionStore backs MCP session persistence**](map-shared-tempstore-session-store.md) — SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting sessions to the mcp_sessions SharedTempStore collection.
### #ttl
- Open [**Session TTL inherits SharedTempStoreFactory default; decorate to change**](practice-session-ttl-not-configurable.md) — Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and is not module-configurable.