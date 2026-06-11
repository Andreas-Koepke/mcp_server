---
schema_version: 2
id: practice-code-style
title: Follow the module's PHP code style conventions
kind: practice
tags:
  - code-style
  - php
  - conventions
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Strict types, final classes, readonly promotion, guard clauses, full type
  hints, why-not-what comments.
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
