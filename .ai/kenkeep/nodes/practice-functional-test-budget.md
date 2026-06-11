---
schema_version: 2
id: practice-functional-test-budget
title: Cap Functional and FunctionalJavaScript tests aggressively
kind: practice
tags:
  - testing
  - performance
  - functional
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  One Functional and one FunctionalJavaScript test class per module, each with a
  single test function and helper methods.
---
Expensive test setup (database, HTTP stack, full bootstrap) must be minimized:

- Consolidate scenarios to reduce expensive setup repetition.
- Prefer helper methods over additional test methods when they share expensive setup.
- **Only allow ONE Functional and FunctionalJavaScript test per module.**
- **Only allow ONE test function for each Functional and FunctionalJavaScript test class.** Use helper methods inside.
