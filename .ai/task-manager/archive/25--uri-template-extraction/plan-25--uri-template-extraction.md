---
id: 25
summary: "Replace hardcoded URI regex with rize/uri-template extraction for proper template-based URI parsing"
created: 2025-12-01
---

# Plan: URI Template Extraction Refactor

## Original Work Order

> fix the issue described in .ai/task-manager/scratch/BUG--uri-template-extraction-refactor.md

## Executive Summary

The MCP Server module currently uses a hardcoded regex pattern to parse resource URIs, while URI templates are defined separately in each resource template plugin. This creates a maintenance burden and will fail when additional resource template plugins are added with overlapping URI patterns.

This plan introduces the `rize/uri-template` library to derive URI parsing logic directly from the template definitions. The library supports RFC 6570 URI Templates and provides an `extract()` method that performs the inverse of template expansion—exactly what's needed for matching and parsing incoming URIs against declared templates.

The refactored approach establishes a single source of truth: the URI template in each plugin defines both how URIs are generated and how they're parsed, eliminating duplication and enabling correct matching for future plugins with overlapping schemes.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
|---------------|--------------|------|
| Hardcoded regex `#^drupal://entity/([^/]+)/(.+)$#` in `parseUri()` | Template-derived extraction using `rize/uri-template` | Eliminate duplication between template definition and parsing logic |
| Prefix matching via `str_starts_with()` in `supportsResource()` | Exact template matching via `UriTemplate::extract()` | Prevent false positives with overlapping URI patterns |
| Variable names hardcoded in regex capture groups | Variable names extracted from template definition | Maintain variable naming consistency with template |
| Each plugin must duplicate parsing logic | Plugins only define template; parsing is automatic | Reduce boilerplate and maintenance burden for new plugins |

### Background

The `ContentEntityResourceTemplate` plugin defines URI templates like `drupal://entity/{entity_type}/{entity_id}`. When the MCP client requests a resource, the `DrupalResourceProvider` must determine which plugin handles the URI and extract the variable values.

Currently, `supportsResource()` uses prefix matching (`str_starts_with`) which is imprecise for overlapping templates. The `parseUri()` method uses a hardcoded regex that must be manually kept in sync with the template definition.

The `rize/uri-template` package (MIT license, used by Google Cloud PHP SDK) provides RFC 6570 compliant template expansion and extraction. Its `extract($template, $uri, strict: true)` method returns `null` for non-matches or an associative array of extracted variables, making it ideal for both matching and parsing.

## Architectural Approach

```mermaid
flowchart TD
    subgraph Current["Current Flow"]
        A1[URI: drupal://entity/node/123] --> B1[extractSchemePrefix]
        B1 --> C1{str_starts_with?}
        C1 -->|yes| D1[Hardcoded Regex]
        D1 --> E1[Manual array construction]
    end

    subgraph Target["Target Flow"]
        A2[URI: drupal://entity/node/123] --> B2[UriTemplate::extract]
        B2 --> C2{Returns vars or null}
        C2 -->|vars array| D2[Use extracted variables directly]
        C2 -->|null| E2[Try next template]
    end
```

### Add rize/uri-template Dependency

**Objective**: Introduce a robust, RFC 6570 compliant URI template library that supports both expansion and extraction.

The `rize/uri-template` package is chosen because:
- Supports both `expand()` (generate URI from template + variables) and `extract()` (parse URI against template)
- PHP 8.1+ compatible (covers our PHP 8.3 requirement)
- MIT licensed
- Actively maintained (v0.4.0 released November 2024)
- Used by Google Cloud PHP SDK

The package will be added to `composer.json` as a runtime dependency.

### Refactor DrupalResourceProvider

**Objective**: Replace prefix-based matching with exact template matching using `UriTemplate::extract()`.

The `DrupalResourceProvider` will receive a `UriTemplate` instance via dependency injection. The `supportsResource()` and `findMatchingResourceTemplate()` methods will iterate through enabled resources and use `extract()` to find exact matches.

Key changes:
- `supportsResource()`: Returns `true` only when `extract()` returns a non-null array for some template
- `findMatchingResourceTemplate()`: Returns the first resource data where extraction succeeds, along with extracted variables
- `extractSchemePrefix()`: Removed entirely—no longer needed

### Refactor ResourceTemplateBase::parseUri()

**Objective**: Replace hardcoded regex with template-derived extraction.

The base class `parseUri()` method will use the plugin's `getUriTemplate()` to perform extraction. This ensures variable names in the returned array match the template definition exactly.

The implementation will:
- Call `$this->getUriTemplate()` to get the template string
- Use `UriTemplate::extract($template, $uri, strict: true)` to parse
- Return the extracted variables array or `null` for non-matches

### Service Registration

**Objective**: Make `UriTemplate` available as a Drupal service for dependency injection.

A simple service entry in `mcp_server.services.yml` will register the `UriTemplate` class. This enables:
- Constructor injection in providers
- Testability via mock injection
- Single instance reuse across the module

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Template syntax compatibility**: RFC 6570 templates may have edge cases where Drupal's simple `{variable}` syntax differs from full RFC support
    - **Mitigation**: The current templates use only simple variable substitution (`{entity_type}`, `{entity_id}`) which is fully RFC 6570 compliant. No complex operators are used.

- **Performance overhead**: `extract()` involves regex generation internally
    - **Mitigation**: The overhead is minimal for the small number of templates being matched. Profile if needed post-implementation.
</details>

<details>
<summary>Implementation Risks</summary>

- **Breaking existing functionality**: Changing URI matching could break existing integrations
    - **Mitigation**: The new matching is more precise, not less. URIs that matched before will continue to match. The only change is that ambiguous cases will now route correctly.

- **Variable naming changes**: Extracted variable names must match what plugins expect
    - **Mitigation**: Variable names come directly from the template (e.g., `{entity_type}` extracts as `entity_type`). Update `parseUri()` consumers if key names differ.
</details>

## Success Criteria

### Primary Success Criteria

1. All existing unit and integration tests pass without modification
2. `supportsResource()` correctly identifies the matching template for a given URI
3. `parseUri()` returns extracted variables with keys matching the template variable names
4. No hardcoded regex patterns remain in URI parsing code
5. Adding a new resource template plugin requires only defining `getUriTemplate()`, not custom parsing logic

## Resource Requirements

### Development Skills

- PHP 8.3 development experience
- Drupal service container and dependency injection
- Understanding of RFC 6570 URI Templates

### Technical Infrastructure

- `rize/uri-template` package (^0.4)
- Existing PHPUnit test framework

## Integration Strategy

The refactoring is internal to the MCP Server module. No changes to the public API or configuration schema are required. The `ResourceTemplateInterface::getUriTemplate()` method already exists and returns the correct templates—this plan simply uses that method for parsing in addition to documentation.

## Notes

- The `rize/uri-template` package is stable and well-tested. Its `extract()` method with `strict: true` provides exact matching semantics needed for correct template routing.
- Future resource template plugins will automatically benefit from correct URI matching without needing custom `parseUri()` implementations.

## Execution Blueprint

### Phase 1: Dependency Setup
**Status**: completed

| Task ID | Task Name | Dependencies | Status |
|---------|-----------|--------------|--------|
| 1 | Add rize/uri-template Composer Dependency | - | completed |

**Validation Gate**: Package installed and available ✓

### Phase 2: Service and Core Refactoring
**Status**: completed

| Task ID | Task Name | Dependencies | Status |
|---------|-----------|--------------|--------|
| 2 | Register UriTemplate as Drupal Service | 1 | completed |
| 3 | Refactor DrupalResourceProvider to Use UriTemplate | 2 | completed |
| 4 | Refactor ResourceTemplateBase::parseUri() | 2 | completed |

**Validation Gate**: Code compiles without errors, cache rebuilds successfully ✓

### Phase 3: Validation
**Status**: completed

| Task ID | Task Name | Dependencies | Status |
|---------|-----------|--------------|--------|
| 5 | Run Tests and Validate Refactoring | 3, 4 | completed |

**Validation Gate**: All tests pass, static analysis clean, linting passes ✓

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2025-12-01

### Results

Successfully refactored URI template handling in the MCP Server module:

- **Added `rize/uri-template` dependency** (^0.4) - RFC 6570 compliant library for URI template expansion and extraction
- **Registered UriTemplate service** - Available via dependency injection as `mcp_server.uri_template`
- **Refactored DrupalResourceProvider** - Now uses `extract()` for exact template matching instead of prefix-based matching; removed `extractSchemePrefix()` method
- **Refactored ResourceTemplateBase::parseUri()** - Now derives parsing from `getUriTemplate()` instead of hardcoded regex

**Validation Results:**
- All 40 PHPUnit tests pass (unit, kernel, and functional)
- PHPStan static analysis: 0 errors
- PHPCS linting: 0 errors (3 minor line-length warnings in unrelated file)

### Noteworthy Events

- Added "Rize" to `.cspell.json` spell check dictionary to accommodate the package name
- The refactoring reduced code by ~18 lines while improving extensibility

### Recommendations

- Future resource template plugins will automatically benefit from correct URI matching without needing custom `parseUri()` implementations
- Consider using `expand()` method for URI generation in addition to `extract()` for parsing to complete the single-source-of-truth approach
