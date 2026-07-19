---
type: practice
title: Core ships no admin UI for prompts; companion project owns CRUD
description: >-
  Manage McpPromptConfig via config import in core; CRUD forms and the
  administer permission live in the admin UI companion.
tags:
  - prompts
  - admin-ui
  - companion-project
kk_schema_version: 3
kk_id: practice-prompt-admin-ui-lives-in-companion
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
The core `mcp_server` module deliberately ships no admin UI for `McpPromptConfig`. Prompts are managed as configuration — typically via `drush config:import` or hand-authored config YAML.

CRUD forms for prompts live in the admin UI companion project, which mounts them under `/admin/config/services/mcp-server/prompts` and guards them with the `administer mcp prompt configurations` permission. Do not add prompt admin forms to core.
