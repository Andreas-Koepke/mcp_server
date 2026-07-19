---
type: practice
title: Cap Functional and FunctionalJavaScript tests aggressively
description: >-
  One Functional and one FunctionalJavaScript test class per module, each with a
  single test function and helper methods.
tags:
  - testing
  - performance
  - functional
kk_schema_version: 3
kk_id: practice-functional-test-budget
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Expensive test setup (database, HTTP stack, full bootstrap) must be minimized:

- Consolidate scenarios to reduce expensive setup repetition.
- Prefer helper methods over additional test methods when they share expensive setup.
- **Only allow ONE Functional and FunctionalJavaScript test per module.**
- **Only allow ONE test function for each Functional and FunctionalJavaScript test class.** Use helper methods inside.
