---
type: practice
title: Follow the module's PHP code style conventions
description: >-
  Strict types, final classes, readonly promotion, guard clauses, full type
  hints, why-not-what comments.
tags:
  - code-style
  - php
  - conventions
kk_schema_version: 3
kk_id: practice-code-style
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Project-wide PHP style rules:

- **Strict types**: always `declare(strict_types=1);`
- **Classes**: prefer `final`; use constructor property promotion with `readonly` where possible
- **Variables**: `snake_case` for locals/parameters, `lowerCamelCase` for class properties
- **Guard clauses**: early returns to reduce nesting; avoid deep conditionals
- **Array operations**: prefer `array_filter()`, `array_map()`, `array_reduce()` over `foreach` with conditionals
- **Type hints**: full type declarations; avoid `@var` comments (use conditionals for refinement)
- **Comments**: explain _why_, not _what_ or _how_; 80-char limit in comments
- **Getters/Setters**: avoid; use `public readonly` for read-only, `public` for read-write
- **Data objects**: favor plain data objects over keyed arrays for better DX
- **Error handling**: specific exception classes; never suppress errors in production code
