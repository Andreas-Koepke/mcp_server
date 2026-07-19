---
type: map
title: mcp_server_ui prompt form lists all completion provider definitions
description: >-
  The Admin UI companion PluginSelectionFormTrait builds completion-provider
  checkboxes from ArgumentCompletionProviderManager::getDefinitions().
tags:
  - completion
  - ui
  - companion
  - admin
kk_schema_version: 3
kk_id: map-mcp-server-ui-prompt-form-lists-all-completion-provider-definitions
kk_derived_from: []
kk_relates_to:
  - map-companion-projects
  - practice-completion-provider-plugin-contract
  - practice-prompt-admin-ui-lives-in-companion
kk_depends_on: []
kk_confidence: medium
---
In the `mcp_server_ui` companion project, `PluginSelectionFormTrait::injectPluginSelector()` loads every completion provider definition from `ArgumentCompletionProviderManager` and renders labeled checkboxes on the prompt configuration form.

With the unified provider type, that list includes all site completion providers unless the UI adds its own filtering later.

<!-- kk:related:start -->
# Related

- Related: [map-companion-projects](/architecture/map-companion-projects.md)
- Related: [practice-completion-provider-plugin-contract](/prompts/practice-completion-provider-plugin-contract.md)
- Related: [practice-prompt-admin-ui-lives-in-companion](/prompts/practice-prompt-admin-ui-lives-in-companion.md)
<!-- kk:related:end -->
