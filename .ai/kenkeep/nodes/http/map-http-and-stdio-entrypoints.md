---
schema_version: 2
id: map-http-and-stdio-entrypoints
title: 'HTTP /_mcp and STDIO drush mcp:server entry points'
kind: map
tags:
  - http
  - stdio
  - controller
  - drush
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Two entry points run the same server: McpServerController serves /_mcp (cookie
  auth); drush mcp:server runs it over STDIN/STDOUT.
---
**HTTP**: `McpServerController::handle()` (`src/Controller/McpServerController.php`) serves `/_mcp` (GET + POST) using the `cookie` auth provider. It converts Symfony `Request` to PSR-7, hands it to `StreamableHttpTransport`, inspects responses for auth error markers (converting to HTTP 401/403), and converts the PSR-7 response back to Symfony.

**STDIO**: `drush mcp:server` (alias `mcps`) runs the same server over STDIN/STDOUT via `McpServerCommands` (`src/Commands/McpServerCommands.php`).
