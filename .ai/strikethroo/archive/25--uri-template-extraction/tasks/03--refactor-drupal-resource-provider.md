---
id: 3
group: "core-refactor"
dependencies: [2]
status: "completed"
created: 2025-12-01
skills:
  - php
  - drupal-services
  - uri-templates
---
# Refactor DrupalResourceProvider to Use UriTemplate

## Objective
Replace prefix-based URI matching in `DrupalResourceProvider` with exact template matching using `UriTemplate::extract()`.

## Skills Required
- PHP 8.3 development
- Drupal service injection
- RFC 6570 URI Template extraction

## Acceptance Criteria
- [ ] `DrupalResourceProvider` receives `UriTemplate` via constructor injection
- [ ] `supportsResource()` uses `extract()` for exact matching
- [ ] `findMatchingResourceTemplate()` uses `extract()` and returns matching data
- [ ] `extractSchemePrefix()` method is removed
- [ ] Service definition updated with new dependency

## Technical Requirements
- Edit `/var/www/html/web/modules/contrib/mcp_server/src/Capability/Provider/DrupalResourceProvider.php`
- Add `Rize\UriTemplate` as constructor parameter
- Update `mcp_server.services.yml` to inject `@mcp_server.uri_template`
- Refactor `supportsResource()` to iterate templates and use `extract($template, $uri, strict: true)`
- Refactor `findMatchingResourceTemplate()` similarly
- Remove `extractSchemePrefix()` method entirely

## Input Dependencies
- Task 2: UriTemplate service must be registered

## Output Artifacts
- Refactored `DrupalResourceProvider.php`
- Updated service definition in `mcp_server.services.yml`

## Implementation Notes
Key behavior change: `extract()` returns `null` for non-matches, making it perfect for both support checking and variable extraction in one call.

```php
foreach ($enabled_resources as $resource_data) {
    $template = $resource_data['uri'] ?? '';
    $vars = $this->uriTemplate->extract($template, $uri, strict: true);
    if ($vars !== null) {
        return true; // or return $resource_data for findMatchingResourceTemplate
    }
}
```
