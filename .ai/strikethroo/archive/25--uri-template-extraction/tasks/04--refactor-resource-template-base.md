---
id: 4
group: "core-refactor"
dependencies: [2]
status: "completed"
created: 2025-12-01
skills:
  - php
  - drupal-plugins
  - uri-templates
---
# Refactor ResourceTemplateBase::parseUri() to Use UriTemplate

## Objective
Replace the hardcoded regex in `ResourceTemplateBase::parseUri()` with template-derived extraction using `UriTemplate::extract()`.

## Skills Required
- PHP 8.3 development
- Drupal plugin architecture
- RFC 6570 URI Template extraction

## Acceptance Criteria
- [ ] `parseUri()` uses `getUriTemplate()` to obtain the template string
- [ ] `parseUri()` uses `UriTemplate::extract()` instead of hardcoded regex
- [ ] Extracted variable names match template variable names exactly
- [ ] Return type and null behavior preserved
- [ ] No hardcoded regex patterns remain in the method

## Technical Requirements
- Edit `/var/www/html/web/modules/contrib/mcp_server/src/Plugin/ResourceTemplateBase.php`
- Create a new `UriTemplate` instance inside `parseUri()` (or inject via DI if preferred)
- Use `$this->getUriTemplate()` to get the template string
- Call `extract($template, $uri, strict: true)` and return the result

## Input Dependencies
- Task 2: UriTemplate service available (though direct instantiation is acceptable here)

## Output Artifacts
- Refactored `ResourceTemplateBase.php` with template-based parsing

## Implementation Notes
The current regex `#^drupal://entity/([^/]+)/(.+)$#` captures two groups and returns them as `entity_type` and `entity_id`. The template `drupal://entity/{entity_type}/{entity_id}` will extract the same values but with names derived from the template.

Note: The current hardcoded regex returns keys `entity_type` and `entity_id`. The ContentEntityResourceTemplate uses template `drupal://entity/{entity_type}/{entity_id}`, so extracted keys will match. Verify consumers handle this correctly.
