# kenkeep Index: notifications

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
_None yet._

## Components (what exists)
- Open [**Notification provider plugin type ships as contract only**](map-notification-provider-contract-only.md) to learn about: The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK. #notifications #plugins #unimplemented #extension-point

## By topic

### #extension-point
- Open [**Add PSR-15 transport middleware via the mcp_server.transport_middleware tag**](../http/practice-register-transport-middleware.md) — Tag a service with mcp_server.transport_middleware and a priority; TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
- Open [**ChainServerResolver picks the server answering at the base path**](../http/map-server-resolver-chain.md) — Services tagged mcp_server.server_resolver run by priority; DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a resolver to vary the base-path server by role or request.
- Open [**Notification provider plugin type ships as contract only**](map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
### #notifications
- Open [**Notification provider plugin type ships as contract only**](map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.
### #plugins
- Open [**ArgumentCompletionProvider plugins for prompt and resource arguments**](../prompts/practice-completion-provider-plugin-contract.md) — ArgumentCompletionProvider plugins implement getCompletions() and are configurable; one plugin pool serves prompts and resources.
- Open [**ResourceProviderInterface: concrete-URI plugins**](../resources/map-resource-provider-interface.md) — Plugins discovered via #\[ResourceProvider\]; enumerate concrete URIs via getResources() and serve content via getResourceContent().
- Open [**Resource template provider plugin contract and registration**](../resources/map-resource-template-provider-plugin-surface.md) — ResourceTemplateProviderInterface + attribute, config enablement, optional URI-variable completion declarations.
### #unimplemented
- Open [**Notification provider plugin type ships as contract only**](map-notification-provider-contract-only.md) — The #\[Notification\] attribute, manager, interface and base class exist, but no providers ship and nothing registers them with the SDK.