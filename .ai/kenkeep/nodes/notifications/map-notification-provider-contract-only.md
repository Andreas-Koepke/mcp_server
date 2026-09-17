---
type: map
title: Notification provider plugin type ships as contract only
description: >-
  The #[Notification] attribute, manager, interface and base class exist, but no
  providers ship and nothing registers them with the SDK.
tags:
  - notifications
  - plugins
  - unimplemented
  - extension-point
kk_schema_version: 3
kk_id: map-notification-provider-contract-only
kk_derived_from: []
kk_relates_to:
  - map-capability-registration-phases
kk_depends_on: []
kk_confidence: high
---
The module defines a fifth plugin type for notifications: `#[Notification]` attribute, `NotificationDefinition`, `NotificationProviderInterface::getNotifications(): iterable`, `NotificationProviderBase` (returning `[]`), and `NotificationProviderManager` scanning `Plugin/mcp_server/Notification` with alter hook `mcp_server_notification`.

This is the contract only. No provider plugins ship, the interface docblock says so explicitly ("Phase 1 ships the contract only; no providers exist"), and — unlike the other four types — `McpServerFactory` does not inject `plugin.manager.mcp_server.notification` or register notifications with the SDK builder at all.

Writing a notification provider plugin today therefore has no runtime effect: the manager will discover it, but nothing consumes `getNotifications()`. Do not assume parity with the four registered capability types in [[map-capability-registration-phases]].
