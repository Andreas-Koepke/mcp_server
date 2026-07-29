---
type: practice
title: Log through mcp_server.context_logger to keep context values in watchdog
description: >-
  McpContextLogger appends key="@mcp_key" suffixes so unreferenced context
  values survive into dblog; the suffix format is load-bearing.
tags:
  - logging
  - watchdog
  - psr-3
  - debugging
kk_schema_version: 3
kk_id: practice-log-context-via-mcp-context-logger
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Drupal's `LoggerChannel` only preserves context values that appear as placeholders in the message string; everything else is silently dropped before it reaches watchdog. `McpContextLogger` (`src/Logger/McpContextLogger.php`) decorates the PSR-3 channel and appends `key="@mcp_key"` suffixes for any context value the message does not already reference, forcing the backend to retain them.

The `@mcp_`-prefixed placeholder suffix format is intentional and load-bearing, not cosmetic — removing it drops the values. The decorator:

- skips keys already referenced in either PSR-3 (`{key}`) or Drupal-native (`@key`, `%key`, `:key`) form, since re-appending would duplicate and garble the message;
- expands a `Throwable` under the `exception` key via `Error::decodeException()`, dropping the raw `backtrace` and `severity_level`;
- JSON-encodes arrays and objects and truncates them at 2000 characters.

Inject `@mcp_server.context_logger` rather than `@logger.channel.mcp_server` when the call site logs structured context. `McpServerFactory` receives the decorator and hands it to the SDK builder, so SDK-internal logging benefits too.
