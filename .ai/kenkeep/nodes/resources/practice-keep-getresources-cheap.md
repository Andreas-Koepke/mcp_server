---
schema_version: 2
id: practice-keep-getresources-cheap
title: Keep getResources() cheap; defer work to getResourceContent()
kind: practice
tags:
  - resources
  - performance
  - practice
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  getResources() runs on every resources/list call; do enumeration only and push
  content generation into getResourceContent().
---
`getResources()` runs at `resources/list` time, so it must stay cheap — limit it to enumerating URIs and their metadata. Defer any content building, serialization, or heavy entity loads to `getResourceContent()`, which is only invoked when a client actually reads a specific URI.

This matters more for providers than templates because providers can enumerate many concrete URIs from a single plugin (e.g. one entry per vocabulary or content type), and each appears in every `resources/list` response.
