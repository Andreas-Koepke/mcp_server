---
id: 1
group: "dependency-setup"
dependencies: []
status: "completed"
created: 2025-12-01
skills:
  - composer
  - drupal-module-development
---
# Add rize/uri-template Composer Dependency

## Objective
Add the `rize/uri-template` package as a runtime dependency to the MCP Server module's composer.json.

## Skills Required
- Composer dependency management
- Drupal module development

## Acceptance Criteria
- [ ] `rize/uri-template` package added to `require` section of `composer.json`
- [ ] Version constraint set to `^0.4`
- [ ] `composer install` runs successfully
- [ ] Package is available for use in module code

## Technical Requirements
- Edit `/var/www/html/web/modules/contrib/mcp_server/composer.json`
- Add `"rize/uri-template": "^0.4"` to the `require` section
- Run composer update at the project root to install the dependency

## Input Dependencies
None - this is the first task.

## Output Artifacts
- Updated `composer.json` with new dependency
- Installed `rize/uri-template` package

## Implementation Notes
The `rize/uri-template` package provides RFC 6570 URI Template support with both `expand()` and `extract()` methods. The `extract()` method is key for this refactoring - it parses a URI against a template and returns extracted variables.
