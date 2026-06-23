---
schema_version: 2
nodes_hash: 'sha256:549fd10ae223eed39e894d1e669e40ffbc87a212959f727f7389e3a9199c6ed9'
node_count: 52
---
# kenkeep

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Branches
- Load [`architecture/`](nodes/architecture/index.md) for more information on Core scope, companion projects, and SDK handler bridge architecture; read when changing module boundaries or dependencies.
- Load [`auth/`](nodes/auth/index.md) for more information on MCP authorization and auth-error wiring in core; read when working with per-call authorization, RequestEvent, or HTTP error mapping.
- Load [`conventions/`](nodes/conventions/index.md) for more information on PHP code style, commits, and project conventions; read when formatting code or writing commits.
- Load [`factory/`](nodes/factory/index.md) for more information on McpServerFactory construction and capability registration; read when changing server build or factory wiring.
- Load [`gitlab/`](nodes/gitlab/index.md) for more information on GitLab workflow, issue labels, and CLI tooling; read when managing issues or merge requests.
- Load [`http/`](nodes/http/index.md) for more information on HTTP /_mcp endpoint, transport, and permission setup; read when changing HTTP entry points or middleware.
- Load [`mcp/`](nodes/mcp/index.md) for more information on MCP protocol naming and wire-name validation; read when working with MCP wire identifiers or derivatives.
- Load [`policy/`](nodes/policy/index.md) for more information on Project policies such as no BC layers and no runtime code generation; read when considering compatibility or security policy.
- Load [`prompts/`](nodes/prompts/index.md) for more information on MCP prompt config entities, registration, and argument completion; read when working with prompts or prompt arguments.
- Load [`references/`](nodes/references/index.md) for more information on Topical references/ documentation tree and cross-reference conventions; read when updating docs or cross-references.
- Load [`resources/`](nodes/resources/index.md) for more information on MCP resource providers, templates, and cacheability; read when adding or changing resource providers.
- Load [`sessions/`](nodes/sessions/index.md) for more information on MCP session persistence, TTL, and garbage collection; read when working with session storage or lifecycle.
- Load [`testing/`](nodes/testing/index.md) for more information on Test commands, scope, and functional-test budget; read when adding tests or changing test strategy.
- Load [`tools/`](nodes/tools/index.md) for more information on MCP tool plugin system, discovery, registration, and dispatch; read when authoring, discovering, or registering tools.

## Components (what exists)
- Open [**Four capability types registered during server build**](nodes/map-capability-registration-phases.md) to learn about: Build phase registers tools, prompts, resources, and notifications; each uses a distinct registration path. #capabilities #build #tools #prompts #resources
