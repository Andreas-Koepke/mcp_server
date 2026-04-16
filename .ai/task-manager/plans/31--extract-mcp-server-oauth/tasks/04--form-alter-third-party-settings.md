---
id: 4
group: "form-integration"
dependencies:
  - 2
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# McpToolConfig Form Alter and Entity Builder for Third-Party Settings

## Objective
Implement form alters in `mcp_server_oauth.module` that add OAuth configuration (authentication mode + scopes) to the `McpToolConfig` entity form, persisting values as third-party settings under the `mcp_server_oauth` namespace.

## Skills Required
- drupal-backend: Drupal Form API, hook_form_alter, third-party settings, entity builder callbacks.

## Acceptance Criteria
- [ ] `mcp_server_oauth.module` implements `hook_form_mcp_tool_config_edit_form_alter()` and `hook_form_mcp_tool_config_add_form_alter()` (the add variant delegates to edit).
- [ ] The form alter adds a `details` group `oauth` with `authentication_mode` select (`disabled`|`required`) and `scopes` multi-select (populated from `OAuthScopeDiscoveryService::getAvailableScopes()`).
- [ ] The `scopes` field is conditionally visible via `#states` only when `authentication_mode === 'required'`.
- [ ] Default values are populated from `$entity->getThirdPartySettings('mcp_server_oauth')`.
- [ ] An entity builder callback writes submitted values via `$entity->setThirdPartySetting('mcp_server_oauth', ...)`.
- [ ] Guard clause: if the form object's entity is not a `McpToolConfig` instance from `mcp_server_tool_bridge`, the alter returns without modifying the form (safe when tool bridge is absent).
- [ ] Lint passes.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Uses `#tree => TRUE` on the `oauth` form group.
- Entity builder registered via `$form['#entity_builders'][]`.
- The `OAuthScopeDiscoveryService` is fetched from the container via `\Drupal::service('mcp_server_oauth.scope_discovery')` (procedural hook context).
- Must work with Drupal 11 Form API.

## Input Dependencies
- Task 1: Schema file for third-party settings validation.
- Task 2: `OAuthScopeDiscoveryService` must be available as `mcp_server_oauth.scope_discovery`.

## Output Artifacts
- Populated `mcp_server_oauth.module` with form alter hooks and entity builder callback.

## Implementation Notes

<details>
<summary>Detailed guidance</summary>

### Form alter structure

```php
<?php

declare(strict_types=1);

/**
 * @file
 * Hook implementations for the MCP Server OAuth module.
 */

use Drupal\Core\Form\FormStateInterface;

/**
 * Implements hook_form_mcp_tool_config_add_form_alter().
 */
function mcp_server_oauth_form_mcp_tool_config_add_form_alter(array &$form, FormStateInterface $form_state): void {
  mcp_server_oauth_form_mcp_tool_config_edit_form_alter($form, $form_state);
}

/**
 * Implements hook_form_mcp_tool_config_edit_form_alter().
 */
function mcp_server_oauth_form_mcp_tool_config_edit_form_alter(array &$form, FormStateInterface $form_state): void {
  // Guard: only alter if the entity is an McpToolConfig from the tool bridge.
  $entity = $form_state->getFormObject()->getEntity();
  if (!$entity instanceof \Drupal\mcp_server_tool_bridge\Entity\McpToolConfig) {
    return;
  }

  $auth_mode = $entity->getThirdPartySetting('mcp_server_oauth', 'authentication_mode', 'disabled');
  $scopes = $entity->getThirdPartySetting('mcp_server_oauth', 'scopes', []);

  // Fetch available scopes from the discovery service.
  /** @var \Drupal\mcp_server_oauth\Service\OAuthScopeDiscoveryService $discovery */
  $discovery = \Drupal::service('mcp_server_oauth.scope_discovery');
  $available_scopes = $discovery->getAvailableScopes();
  $scope_options = array_combine($available_scopes, $available_scopes);

  $form['oauth'] = [
    '#type' => 'details',
    '#title' => t('OAuth2 Authorization'),
    '#tree' => TRUE,
    '#open' => $auth_mode !== 'disabled',
  ];

  $form['oauth']['authentication_mode'] = [
    '#type' => 'select',
    '#title' => t('Authentication mode'),
    '#options' => [
      'disabled' => t('Disabled'),
      'required' => t('Required'),
    ],
    '#default_value' => $auth_mode,
  ];

  $form['oauth']['scopes'] = [
    '#type' => 'select',
    '#title' => t('Required scopes'),
    '#options' => $scope_options,
    '#default_value' => $scopes,
    '#multiple' => TRUE,
    '#states' => [
      'visible' => [
        ':input[name="oauth[authentication_mode]"]' => ['value' => 'required'],
      ],
    ],
  ];

  $form['#entity_builders'][] = 'mcp_server_oauth_mcp_tool_config_builder';
}

/**
 * Entity builder for McpToolConfig OAuth third-party settings.
 */
function mcp_server_oauth_mcp_tool_config_builder(string $entity_type_id, $entity, array &$form, FormStateInterface $form_state): void {
  $oauth_values = $form_state->getValue('oauth', []);
  $auth_mode = $oauth_values['authentication_mode'] ?? 'disabled';
  $scopes = array_values($oauth_values['scopes'] ?? []);

  $entity->setThirdPartySetting('mcp_server_oauth', 'authentication_mode', $auth_mode);
  $entity->setThirdPartySetting('mcp_server_oauth', 'scopes', $scopes);
}
```

**Notes:**
- Check that `McpToolConfig` is at `Drupal\mcp_server_tool_bridge\Entity\McpToolConfig` (phase 3 deliverable). If it's still in `Drupal\mcp_server\Entity\McpToolConfig`, use the correct namespace. The guard should use `instanceof` against whatever entity class provides `getThirdPartySetting()`.
- `getAvailableScopes()` returns an array of scope strings. Check the actual method signature in the relocated `OAuthScopeDiscoveryService` to confirm name and return type.
- The `#states` selector must match the actual rendered input name for `authentication_mode`.

</details>
