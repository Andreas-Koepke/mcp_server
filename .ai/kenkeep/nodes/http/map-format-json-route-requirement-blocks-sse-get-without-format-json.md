---
type: map
title: '_format: json route requirement blocks SSE GET without ?_format=json'
description: >-
  Adding _format: json to /_mcp makes Drupal require json format, so GET Accept:
  text/event-stream no longer matches unless ?_format=json is appended.
tags:
  - http
  - routing
  - sse
  - drupal
kk_schema_version: 3
kk_id: map-format-json-route-requirement-blocks-sse-get-without-format-json
kk_derived_from: []
kk_relates_to:
  - map-http-and-stdio-entrypoints
kk_depends_on: []
kk_confidence: medium
---
The `/_mcp` route serves both JSON-RPC POST and SSE GET. If route requirements include `_format: json`, Drupal only matches requests whose negotiated format resolves to `json`.

POST requests with `Content-Type: application/json` still match. GET SSE clients that send `Accept: text/event-stream` typically fail route matching (often 406) unless the URL includes `?_format=json`.

<!-- kk:related:start -->
# Related

- Related: [map-http-and-stdio-entrypoints](/http/map-http-and-stdio-entrypoints.md)
<!-- kk:related:end -->
