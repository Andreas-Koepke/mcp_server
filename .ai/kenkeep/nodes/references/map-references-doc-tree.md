---
type: map
title: references/ documentation branches by concern
description: >-
  Topical index of references/ subtrees: sdk, tools, prompts, resources, auth,
  notifications.
tags:
  - docs
  - navigation
  - references
kk_schema_version: 3
kk_id: map-references-doc-tree
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
The `references/` tree is partitioned by concern. Load the branch that matches the task:

- **[references/sdk/index.md](references/sdk/index.md)** — how the MCP server is built, HTTP handling at `/_mcp` or STDIO via Drush, how tool calls bypass SDK dispatch, session persistence, SDK class usage.
- **[references/tools/index.md](references/tools/index.md)** — the `#[Tool]` attribute (authoring surface), typed `ToolDefinition`, `ToolPluginInterface`, `ToolPluginManager`. Derivers may clone via `$base->withDerivative(...)` to emit derivative-only fields.
- **[references/prompts/index.md](references/prompts/index.md)** — `McpPromptConfig` entities, prompt arguments, polymorphic message templates (text/image/audio/resource), completion provider plugins for autocomplete.
- **[references/resources/index.md](references/resources/index.md)** — `ResourceTemplateProviderInterface` plugins (parameterized URI templates stored in `mcp_server.resource_template_providers`) and `ResourceProviderInterface` plugins (concrete URIs stored in `mcp_server.resource_providers`), URI template matching, plugin config.
- **[references/auth/index.md](references/auth/index.md)** — SDK's `Mcp\Event\RequestEvent` (per-call authorization extension point), `McpAuthorizationDeniedException`, scope validation, how auth failures become HTTP 401/403, RFC 9728 metadata discovery. OAuth2 scope enforcement itself lives in a separate companion project.
- **[references/notifications/index.md](references/notifications/index.md)** — `NotificationProviderInterface` contract, plugin discovery, the notification manager stub.
