---
schema_version: 2
id: map-mcp-prompt-config-entity-shape
title: McpPromptConfig entity fields and structure
kind: map
tags:
  - prompts
  - config-entity
  - schema
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Config entity at src/Entity/McpPromptConfig.php holds id, label, optional
  title/description, arguments, messages, status.
---
`McpPromptConfig` (`src/Entity/McpPromptConfig.php`) is the config entity that defines an MCP prompt. Its fields are: `id` (machine name), `label` (human-readable), optional `title` and `description`, `arguments` (array of argument definitions), `messages` (array of message templates), and `status` (enabled flag).

Each argument entry contains `label`, `machine_name`, `description`, `required` (bool), and an optional `completion_providers` array whose items are `{plugin_id, configuration}` pairs pointing at completion provider plugins.

Each message entry has a `role` of `user` or `assistant` and a `content` array of typed items. Content item types are `text` (with `text`), `image` (with base64 `data` + `mimeType`), `audio` (same shape as image), and `resource` (with `resource.uri`, `resource.mimeType`, `resource.text`).
