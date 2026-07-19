---
type: practice
title: Keep getResources() cheap; defer work to getResourceContent()
description: >-
  getResources() runs on every resources/list call; do enumeration only and push
  content generation into getResourceContent().
tags:
  - resources
  - performance
  - practice
kk_schema_version: 3
kk_id: practice-keep-getresources-cheap
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`getResources()` runs at `resources/list` time, so it must stay cheap — limit it to enumerating URIs and their metadata. Defer any content building, serialization, or heavy entity loads to `getResourceContent()`, which is only invoked when a client actually reads a specific URI.

This matters more for providers than templates because providers can enumerate many concrete URIs from a single plugin (e.g. one entry per vocabulary or content type), and each appears in every `resources/list` response.
