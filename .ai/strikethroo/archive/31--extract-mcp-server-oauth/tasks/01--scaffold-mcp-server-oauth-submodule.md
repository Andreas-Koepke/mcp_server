---
id: 1
group: "submodule-scaffold"
dependencies: []
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Scaffold `mcp_server_oauth` Submodule

## Objective
Create the `modules/mcp_server_oauth/` directory structure with all required Drupal module metadata files so the submodule is discoverable and installable.

## Skills Required
- drupal-backend: Drupal module structure, info.yml, composer.json, config schema authoring.

## Acceptance Criteria
- [ ] `modules/mcp_server_oauth/mcp_server_oauth.info.yml` exists with correct dependencies (`mcp_server:mcp_server`, `simple_oauth:simple_oauth`, `simple_oauth_21:simple_oauth_21`). No dependency on `mcp_server_tool_bridge`.
- [ ] `modules/mcp_server_oauth/composer.json` declares `drupal/simple_oauth` and `e0ipso/simple_oauth_21` requirements.
- [ ] `modules/mcp_server_oauth/mcp_server_oauth.module` exists (empty or with opening `<?php` + `declare(strict_types=1)` — form alters added in task 4).
- [ ] `modules/mcp_server_oauth/config/schema/mcp_server_oauth.schema.yml` defines the `mcp_tool_config.third_party.mcp_server_oauth` mapping with `authentication_mode: string` and `scopes: sequence of string`.
- [ ] `modules/mcp_server_oauth/mcp_server_oauth.services.yml` exists (empty `services:` key — populated in task 2).
- [ ] Lint passes: `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_oauth/`.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Drupal 11 module info.yml format (`type: module`, `core_version_requirement: ^11`, `package: MCP`).
- The `composer.json` must use `drupal-module` type and set the correct `name` (e.g., `drupal/mcp_server_oauth`).
- The config schema key must be `mcp_tool_config.third_party.mcp_server_oauth` to align with Drupal's third-party settings schema convention.

## Input Dependencies
None — this is the first task.

## Output Artifacts
- `modules/mcp_server_oauth/` directory with info.yml, composer.json, .module, services.yml, and config/schema/mcp_server_oauth.schema.yml.

## Implementation Notes

<details>
<summary>Detailed guidance</summary>

1. Create `modules/mcp_server_oauth/mcp_server_oauth.info.yml`:
   ```yaml
   name: 'MCP Server OAuth'
   type: module
   description: 'Provides OAuth2 scope-based authorization for MCP Server tools via McpAuthorizeCallEvent.'
   package: MCP
   core_version_requirement: ^11
   dependencies:
     - mcp_server:mcp_server
     - simple_oauth:simple_oauth
     - simple_oauth_21:simple_oauth_21
   ```

2. Create `modules/mcp_server_oauth/composer.json`:
   ```json
   {
     "name": "drupal/mcp_server_oauth",
     "type": "drupal-module",
     "description": "OAuth2 scope-based authorization for MCP Server tools.",
     "require": {
       "drupal/simple_oauth": "^6",
       "e0ipso/simple_oauth_21": "^1"
     }
   }
   ```
   Verify the version constraints match the project's existing composer.lock.

3. Create `modules/mcp_server_oauth/mcp_server_oauth.module`:
   ```php
   <?php

   declare(strict_types=1);

   /**
    * @file
    * Hook implementations for the MCP Server OAuth module.
    */
   ```

4. Create `modules/mcp_server_oauth/mcp_server_oauth.services.yml`:
   ```yaml
   services: {}
   ```

5. Create `modules/mcp_server_oauth/config/schema/mcp_server_oauth.schema.yml`:
   ```yaml
   mcp_tool_config.third_party.mcp_server_oauth:
     type: mapping
     label: 'MCP Server OAuth settings'
     mapping:
       authentication_mode:
         type: string
         label: 'Authentication mode'
       scopes:
         type: sequence
         label: 'Required OAuth scopes'
         sequence:
           type: string
           label: 'Scope'
   ```

6. Run `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_oauth/` and fix any lint issues.

</details>
