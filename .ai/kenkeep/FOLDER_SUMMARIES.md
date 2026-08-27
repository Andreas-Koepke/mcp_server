---
schema_version: 1
summaries:
  architecture: >-
    Core scope, platform requirements, companion projects, settings, logging,
    the instructions alter hook, and SDK handler bridge architecture; read when
    changing module boundaries, configuration, or dependencies
  auth: >-
    MCP authorization and auth-error wiring in core; read when working with
    per-call authorization, RequestEvent, or HTTP error mapping
  conventions: >-
    PHP code style, commits, and project conventions; read when formatting code
    or writing commits
  factory: >-
    the four MCP capability types, their factory registration paths, and the
    SDK-attribute discovery escape hatch; read when changing server build or
    capability registration
  gitlab: >-
    GitLab workflow, issue labels, cross-reference syntax, and CLI tooling; read
    when managing issues or merge requests
  http: >-
    the /mcp and /mcp/{id} endpoints, the server resolver chain, the base-path
    parameter, transport middleware, session locking, CORS, and auth-error
    responses; read when changing HTTP entry points, middleware, server
    selection, or endpoint access
  notifications: >-
    the contract-only MCP notification provider plugin type; read before
    assuming notifications are wired up
  mcp: >-
    MCP protocol naming and wire-name validation; read when working with MCP
    wire identifiers or derivatives
  policy: >-
    Project policies such as no BC layers and no runtime code generation; read
    when considering compatibility or security policy
  prompts: >-
    MCP prompt config entities, registration, and argument completion; read when
    working with prompts or prompt arguments
  resources: >-
    MCP resource providers, templates, and cacheability; read when adding or
    changing resource providers
  sessions: >-
    MCP session persistence, TTL, and garbage collection; read when working with
    session storage or lifecycle
  testing: >-
    Test commands, scope, and functional-test budget; read when adding tests or
    changing test strategy
  tools: >-
    MCP tool plugin system, discovery, registration, and dispatch; read when
    authoring, discovering, or registering tools
---
# kenkeep Folder Summaries

- `architecture`: Core scope, platform requirements, companion projects, settings, logging, the instructions alter hook, and SDK handler bridge architecture; read when changing module boundaries, configuration, or dependencies
- `auth`: MCP authorization and auth-error wiring in core; read when working with per-call authorization, RequestEvent, or HTTP error mapping
- `conventions`: PHP code style, commits, and project conventions; read when formatting code or writing commits
- `factory`: the four MCP capability types, their factory registration paths, and the SDK-attribute discovery escape hatch; read when changing server build or capability registration
- `gitlab`: GitLab workflow, issue labels, cross-reference syntax, and CLI tooling; read when managing issues or merge requests
- `http`: the /mcp and /mcp/{id} endpoints, the server resolver chain, the base-path parameter, transport middleware, session locking, CORS, and auth-error responses; read when changing HTTP entry points, middleware, server selection, or endpoint access
- `notifications`: the contract-only MCP notification provider plugin type; read before assuming notifications are wired up
- `mcp`: MCP protocol naming and wire-name validation; read when working with MCP wire identifiers or derivatives
- `policy`: Project policies such as no BC layers and no runtime code generation; read when considering compatibility or security policy
- `prompts`: MCP prompt config entities, registration, and argument completion; read when working with prompts or prompt arguments
- `resources`: MCP resource providers, templates, and cacheability; read when adding or changing resource providers
- `sessions`: MCP session persistence, TTL, and garbage collection; read when working with session storage or lifecycle
- `testing`: Test commands, scope, and functional-test budget; read when adding tests or changing test strategy
- `tools`: MCP tool plugin system, discovery, registration, and dispatch; read when authoring, discovering, or registering tools
