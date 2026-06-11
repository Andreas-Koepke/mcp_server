---
id: 2
group: "service-setup"
dependencies: [1]
status: "completed"
created: 2025-12-01
skills:
  - drupal-services
  - dependency-injection
---
# Register UriTemplate as Drupal Service

## Objective
Add a service definition for `Rize\UriTemplate` in `mcp_server.services.yml` to enable dependency injection.

## Skills Required
- Drupal service container configuration
- Dependency injection patterns

## Acceptance Criteria
- [ ] Service entry added to `mcp_server.services.yml`
- [ ] Service can be injected into other services
- [ ] No autowiring issues or circular dependencies

## Technical Requirements
- Edit `/var/www/html/web/modules/contrib/mcp_server/mcp_server.services.yml`
- Add a simple service definition for `Rize\UriTemplate`
- Use a service alias like `mcp_server.uri_template` for cleaner references

## Input Dependencies
- Task 1: `rize/uri-template` package must be installed

## Output Artifacts
- Updated `mcp_server.services.yml` with UriTemplate service

## Implementation Notes
The UriTemplate class has no constructor dependencies, making it a simple service to register. Example:
```yaml
mcp_server.uri_template:
  class: Rize\UriTemplate
```
