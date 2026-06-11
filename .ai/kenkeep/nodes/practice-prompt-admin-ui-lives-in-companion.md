---
schema_version: 2
id: practice-prompt-admin-ui-lives-in-companion
title: Core ships no admin UI for prompts; companion project owns CRUD
kind: practice
tags:
  - prompts
  - admin-ui
  - companion-project
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Manage McpPromptConfig via config import in core; CRUD forms and the
  administer permission live in the admin UI companion.
---
The core `mcp_server` module deliberately ships no admin UI for `McpPromptConfig`. Prompts are managed as configuration — typically via `drush config:import` or hand-authored config YAML.

CRUD forms for prompts live in the admin UI companion project, which mounts them under `/admin/config/services/mcp-server/prompts` and guards them with the `administer mcp prompt configurations` permission. Do not add prompt admin forms to core.
