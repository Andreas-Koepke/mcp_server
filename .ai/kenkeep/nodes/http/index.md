---
schema_version: 2
nodes_hash: 'sha256:aad357108279df7a211b5d1b78d26cc7ffc7866b312ab65e795845ca14d5194f'
node_count: 3
summary: >-
  HTTP /_mcp endpoint, transport, and permission setup; read when changing HTTP
  entry points or middleware
---
# kenkeep Index: http

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) to learn about: The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access. #permissions #http #breaking-change
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) to learn about: Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s. #http #cors #middleware #transport

## Components (what exists)
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) to learn about: Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT. #http #stdio #controller #drush

## By topic

### #http
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
- Open [**Map auth denials to HTTP via McpAuthorizationDeniedException**](../auth/practice-auth-error-http-status-mapping.md) — Subscribers throw McpAuthorizationDeniedException with a status code; the controller catches it and emits the matching HTTP response.
### #breaking-change
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #controller
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #cors
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #drush
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #middleware
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #permissions
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #stdio
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #transport
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
