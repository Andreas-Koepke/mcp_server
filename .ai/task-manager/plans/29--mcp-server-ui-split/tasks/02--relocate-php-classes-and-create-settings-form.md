---
id: 2
group: "class-relocation"
dependencies: [1]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Relocate PHP classes to mcp_server_ui and create McpServerSettingsForm

## Objective
Move all admin-facing PHP classes from `mcp_server` core into the `mcp_server_ui` submodule with updated namespaces, create the new `McpServerSettingsForm`, and delete the originals from core.

## Skills Required
- drupal-backend: Entity handler patterns, ConfigFormBase form pattern
- php: Namespace changes, use-statement auditing

## Acceptance Criteria
- [ ] `modules/mcp_server_ui/src/Form/McpPromptConfigForm.php` exists with namespace `Drupal\mcp_server_ui\Form`
- [ ] `modules/mcp_server_ui/src/McpPromptConfigListBuilder.php` exists with namespace `Drupal\mcp_server_ui`
- [ ] `modules/mcp_server_ui/src/Form/ResourcePluginSettingsForm.php` exists with namespace `Drupal\mcp_server_ui\Form`
- [ ] `modules/mcp_server_ui/src/Form/PluginSelectionFormTrait.php` exists with namespace `Drupal\mcp_server_ui\Form`
- [ ] `modules/mcp_server_ui/src/Form/McpServerSettingsForm.php` exists, extends `ConfigFormBase`, edits all 6 keys of `mcp_server.settings`
- [ ] Original files deleted from `src/Form/McpPromptConfigForm.php`, `src/McpPromptConfigListBuilder.php`, `src/Form/ResourcePluginSettingsForm.php`, `src/Form/PluginSelectionFormTrait.php`
- [ ] `grep -r "Drupal\\\\mcp_server\\\\Form\\\\McpPromptConfigForm" src/` returns zero matches
- [ ] `grep -r "Drupal\\\\mcp_server\\\\McpPromptConfigListBuilder" src/` returns zero matches
- [ ] All moved files have correct `use` statements pointing to core services (e.g., `Drupal\mcp_server\Plugin\*` managers)

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- The `McpServerSettingsForm` must:
  - Extend `Drupal\Core\Form\ConfigFormBase`
  - Return `['mcp_server.settings']` from `getEditableConfigNames()`
  - Have form ID `mcp_server_ui_settings`
  - Expose all 6 config keys: `server_name`, `server_version`, `pagination_limit`, `session_ttl`, `pending.poll_interval_ms`, `pending.sampling_timeout`, `pending.elicitation_timeout`
  - Use `min`/`max`/`required` form constraints (no custom validators)
- Moved classes must update internal `use` of `PluginSelectionFormTrait` to the new namespace

## Input Dependencies
- Task 1: submodule directory structure must exist

## Output Artifacts
- All PHP classes in their new locations under `modules/mcp_server_ui/`
- Original files removed from core `src/`
- New `McpServerSettingsForm` class

## Implementation Notes
<details>

### Relocating classes

1. **McpPromptConfigForm**: Copy `src/Form/McpPromptConfigForm.php` to `modules/mcp_server_ui/src/Form/McpPromptConfigForm.php`. Change namespace from `Drupal\mcp_server\Form` to `Drupal\mcp_server_ui\Form`. Update the `use` statement for `PluginSelectionFormTrait` to `Drupal\mcp_server_ui\Form\PluginSelectionFormTrait`. Keep all `use` statements that reference `Drupal\mcp_server\Plugin\*` or `Drupal\mcp_server\Entity\*` — those stay in core.

2. **McpPromptConfigListBuilder**: Copy `src/McpPromptConfigListBuilder.php` to `modules/mcp_server_ui/src/McpPromptConfigListBuilder.php`. Change namespace from `Drupal\mcp_server` to `Drupal\mcp_server_ui`.

3. **ResourcePluginSettingsForm**: Copy `src/Form/ResourcePluginSettingsForm.php` to `modules/mcp_server_ui/src/Form/ResourcePluginSettingsForm.php`. Change namespace to `Drupal\mcp_server_ui\Form`. Update `PluginSelectionFormTrait` use statement.

4. **PluginSelectionFormTrait**: Copy `src/Form/PluginSelectionFormTrait.php` to `modules/mcp_server_ui/src/Form/PluginSelectionFormTrait.php`. Change namespace to `Drupal\mcp_server_ui\Form`.

5. Delete the four original files from core `src/`.

6. Run `grep -r "Drupal\\\\mcp_server\\\\Form\\\\McpPromptConfigForm" src/` and `grep -r "Drupal\\\\mcp_server\\\\McpPromptConfigListBuilder" src/` to confirm zero matches. If any references exist in core, fix them.

### Creating McpServerSettingsForm

7. Create `modules/mcp_server_ui/src/Form/McpServerSettingsForm.php`:
   ```php
   <?php

   declare(strict_types=1);

   namespace Drupal\mcp_server_ui\Form;

   use Drupal\Core\Form\ConfigFormBase;
   use Drupal\Core\Form\FormStateInterface;

   final class McpServerSettingsForm extends ConfigFormBase {

     protected function getEditableConfigNames(): array {
       return ['mcp_server.settings'];
     }

     public function getFormId(): string {
       return 'mcp_server_ui_settings';
     }

     public function buildForm(array $form, FormStateInterface $form_state): array {
       $config = $this->config('mcp_server.settings');

       $form['server_name'] = [
         '#type' => 'textfield',
         '#title' => $this->t('Server name'),
         '#default_value' => $config->get('server_name'),
         '#required' => TRUE,
       ];
       $form['server_version'] = [
         '#type' => 'textfield',
         '#title' => $this->t('Server version'),
         '#default_value' => $config->get('server_version'),
         '#required' => TRUE,
       ];
       $form['pagination_limit'] = [
         '#type' => 'number',
         '#title' => $this->t('Pagination limit'),
         '#default_value' => $config->get('pagination_limit'),
         '#required' => TRUE,
         '#min' => 1,
         '#max' => 1000,
       ];
       $form['session_ttl'] = [
         '#type' => 'number',
         '#title' => $this->t('Session TTL'),
         '#description' => $this->t('Session time-to-live in seconds.'),
         '#default_value' => $config->get('session_ttl'),
         '#required' => TRUE,
         '#min' => 60,
       ];

       $form['pending'] = [
         '#type' => 'fieldset',
         '#title' => $this->t('Pending request settings'),
       ];
       $form['pending']['poll_interval_ms'] = [
         '#type' => 'number',
         '#title' => $this->t('Poll interval'),
         '#description' => $this->t('Poll interval in milliseconds.'),
         '#default_value' => $config->get('pending.poll_interval_ms'),
         '#required' => TRUE,
         '#min' => 50,
       ];
       $form['pending']['sampling_timeout'] = [
         '#type' => 'number',
         '#title' => $this->t('Sampling timeout'),
         '#description' => $this->t('Sampling timeout in seconds.'),
         '#default_value' => $config->get('pending.sampling_timeout'),
         '#required' => TRUE,
         '#min' => 1,
       ];
       $form['pending']['elicitation_timeout'] = [
         '#type' => 'number',
         '#title' => $this->t('Elicitation timeout'),
         '#description' => $this->t('Elicitation timeout in seconds.'),
         '#default_value' => $config->get('pending.elicitation_timeout'),
         '#required' => TRUE,
         '#min' => 1,
       ];

       return parent::buildForm($form, $form_state);
     }

     public function submitForm(array &$form, FormStateInterface $form_state): void {
       $this->config('mcp_server.settings')
         ->set('server_name', $form_state->getValue('server_name'))
         ->set('server_version', $form_state->getValue('server_version'))
         ->set('pagination_limit', (int) $form_state->getValue('pagination_limit'))
         ->set('session_ttl', (int) $form_state->getValue('session_ttl'))
         ->set('pending.poll_interval_ms', (int) $form_state->getValue('poll_interval_ms'))
         ->set('pending.sampling_timeout', (int) $form_state->getValue('sampling_timeout'))
         ->set('pending.elicitation_timeout', (int) $form_state->getValue('elicitation_timeout'))
         ->save();

       parent::submitForm($form, $form_state);
     }

   }
   ```
   Adjust the exact form elements and config keys after reading the current `config/schema/mcp_server.schema.yml` and `config/install/mcp_server.settings.yml` to ensure all keys are covered.

</details>
