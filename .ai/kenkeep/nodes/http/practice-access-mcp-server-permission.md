---
schema_version: 2
id: practice-access-mcp-server-permission
title: Grant the `access mcp server` permission to MCP-consuming roles
kind: practice
tags:
  - permissions
  - http
  - breaking-change
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  The /_mcp endpoint now requires `access mcp server` (previously `access
  content`). Grant it to any role needing MCP access.
---
The `/_mcp` HTTP endpoint requires the `access mcp server` permission. This replaced the previous `access content` requirement.

When enabling the module on an existing site or wiring up a new MCP client, grant `access mcp server` to any role that needs to call the endpoint. The previous reliance on `access content` no longer applies.
