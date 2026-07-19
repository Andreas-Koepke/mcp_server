# kenkeep Index: http

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) to learn about: The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access. #permissions #http #breaking-change
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) to learn about: Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s. #http #cors #middleware #transport

## Components (what exists)
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) to learn about: Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT. #http #stdio #controller #drush
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) to learn about: Adding _format: json to /_mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended. #http #routing #sse #drupal

## By topic

### #http
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #breaking-change
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #controller
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #cors
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #drupal
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /_mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
### #drush
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #middleware
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.
### #permissions
- Open [**Grant the \`access mcp server\` permission to MCP-consuming roles**](practice-access-mcp-server-permission.md) — The /_mcp endpoint now requires \`access mcp server\` (previously \`access content\`). Grant it to any role needing MCP access.
### #routing
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /_mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
### #sse
- Open [**_format: json route requirement blocks SSE GET without ?_format=json**](map-format-json-route-requirement-blocks-sse-get-without-format-json.md) — Adding _format: json to /_mcp makes Drupal require json format, so GET Accept: text/event-stream no longer matches unless ?_format=json is appended.
### #stdio
- Open [**HTTP /_mcp and STDIO drush mcp:server entry points**](map-http-and-stdio-entrypoints.md) — Two entry points run the same server: McpServerController serves /_mcp (cookie auth); drush mcp:server runs it over STDIN/STDOUT.
### #transport
- Open [**Omit SDK CORS and DNS-rebinding middleware from HTTP transport**](practice-omit-sdk-cors-dns-middleware.md) — Drupal already owns CORS and Host validation; leaving the SDK middleware in produces duplicate CORS headers and 403s.