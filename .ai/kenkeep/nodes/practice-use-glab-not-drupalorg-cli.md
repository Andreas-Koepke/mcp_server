---
schema_version: 2
id: practice-use-glab-not-drupalorg-cli
title: Use glab (not drupalorg-cli) for mcp_server issues
kind: practice
tags:
  - tooling
  - gitlab
  - workflow
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: This module's issues live on GitLab; fetch and edit them with the glab CLI.
---
This is a Drupal module that uses the new GitLab Issues and GitLab MRs. Do not use `drupalorg-cli` to get issue information for this module (mcp_server); instead use the `glab` CLI.
