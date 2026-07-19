---
type: practice
title: Grant the `access mcp server` permission to MCP-consuming roles
description: >-
  The /_mcp endpoint now requires `access mcp server` (previously `access
  content`). Grant it to any role needing MCP access.
tags:
  - permissions
  - http
  - breaking-change
kk_schema_version: 3
kk_id: practice-access-mcp-server-permission
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
The `/_mcp` HTTP endpoint requires the `access mcp server` permission. This replaced the previous `access content` requirement.

When enabling the module on an existing site or wiring up a new MCP client, grant `access mcp server` to any role that needs to call the endpoint. The previous reliance on `access content` no longer applies.
