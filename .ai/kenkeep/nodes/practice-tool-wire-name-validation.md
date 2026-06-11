---
schema_version: 2
id: practice-tool-wire-name-validation
title: Validate tool wire names against MCP NameValidator regex
kind: practice
tags:
  - tools
  - validation
  - mcp-protocol
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Registration enforces `^[a-zA-Z0-9_.\-]{1,64}$` per MCP spec; bad names are
  skipped with a warning, not fatal.
---
When wiring tools into the SDK, `McpServerFactory::registerTools()` runs the encoded plugin ID through the MCP `NameValidator` regex `^[a-zA-Z0-9_.\-]{1,64}$`. Tools whose wire name fails validation are skipped with a logged warning rather than aborting registration.

Name collisions are also handled non-fatally: the first registered name wins and the collision is logged as a warning. Authors of derivers must keep this in mind — derivative IDs that escape the allowed character set silently drop off the catalogue.
