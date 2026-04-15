# Notification Plugin Type

Stub plugin type for MCP notification providers.

## Overview

The notification plugin type defines the API surface for plugins that declare which
MCP notifications the server can emit. Phase 1 ships the contract only -- no concrete
notification providers exist yet.

## Files

| File | Purpose |
|------|---------|
| `src/Attribute/Notification.php` | `#[Notification]` PHP 8 attribute for plugin discovery |
| `src/Plugin/NotificationProviderInterface.php` | Plugin interface with `getNotifications()` |
| `src/Plugin/NotificationProviderBase.php` | Base class with default empty implementation |
| `src/Plugin/NotificationProviderManager.php` | Plugin manager extending `DefaultPluginManager` |

## Service

Service ID: `plugin.manager.mcp_server.notification`

Discovery: attribute-based via `#[Notification]` under `Plugin/Notification` namespaces.
Cache backend: `mcp_server_notification_plugins`, tag: `mcp_server:notifications`.

## Interface

```php
interface NotificationProviderInterface extends PluginInspectionInterface {
  public function getNotifications(): iterable;
}
```

## Status

Phase 1 ships the contract only. `McpServerFactory` accepts the
`NotificationProviderManager` but does not iterate it for registration yet. Future
phases will add concrete providers and wire notification emission into the server
lifecycle.
