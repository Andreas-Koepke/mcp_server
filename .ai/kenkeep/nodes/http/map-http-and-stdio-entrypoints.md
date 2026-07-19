---
type: map
title: 'HTTP /_mcp and STDIO drush mcp:server entry points'
description: >-
  Two entry points run the same server: McpServerController serves /_mcp (cookie
  auth); drush mcp:server runs it over STDIN/STDOUT.
tags:
  - http
  - stdio
  - controller
  - drush
kk_schema_version: 3
kk_id: map-http-and-stdio-entrypoints
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
**HTTP**: `McpServerController::handle()` (`src/Controller/McpServerController.php`) serves `/_mcp` (GET + POST) using the `cookie` auth provider. It converts Symfony `Request` to PSR-7, hands it to `StreamableHttpTransport`, inspects responses for auth error markers (converting to HTTP 401/403), and converts the PSR-7 response back to Symfony.

**STDIO**: `drush mcp:server` (alias `mcps`) runs the same server over STDIN/STDOUT via `McpServerCommands` (`src/Commands/McpServerCommands.php`).
