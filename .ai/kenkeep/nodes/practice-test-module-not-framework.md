---
schema_version: 2
id: practice-test-module-not-framework
title: 'Test what the module does, not what the framework does'
kind: practice
tags:
  - testing
  - philosophy
  - scope
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  If a test would pass or fail regardless of this module's code, it belongs in
  the framework's test suite, not here.
---
**Test module-specific logic**: custom validation/computation/transformation written here, integration between services where module-specific behavior occurs, business rules and workflows unique to this module.

**Do NOT test framework behavior**: base-class functionality inherited from framework parents, standard framework APIs that work the same way for all modules, language features or standard library behavior, framework subsystems (storage, cache, routing) that aren't modified here.

The litmus test: "If the framework implementation changes but maintains the same contract, would this test still be relevant to my module?" If no, you're testing the framework.
