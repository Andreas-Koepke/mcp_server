---
id: 2
group: "plugin-architecture"
dependencies: [1]
status: "completed"
created: "2025-11-18"
completed: "2025-11-18"
skills:
  - drupal-backend
  - forms
---
# Implement Configuration Form in StaticListCompletionProvider

## Objective
Update the StaticListCompletionProvider plugin to implement configuration form methods, replacing the hardcoded textarea in McpPromptConfigForm with plugin-managed configuration.

## Skills Required
- drupal-backend: Drupal Form API, plugin configuration
- forms: Form element definition, validation patterns

## Acceptance Criteria
- [x] StaticListCompletionProvider implements all PluginFormInterface methods
- [x] Configuration form includes textarea for values (one per line)
- [x] Validation ensures at least one value is provided
- [x] getCompletions() uses $this->configuration['values'] instead of parameters
- [x] Default configuration returns ['values' => []]

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Update `src/Plugin/PromptArgumentCompletionProvider/StaticListCompletionProvider.php`
- Remove reliance on external configuration parameters
- Store configuration in plugin instance
- Follow Drupal form validation patterns

## Input Dependencies
- Updated base class from Task 1 with abstract form methods
- Existing StaticListCompletionProvider implementation
- Form API patterns from Drupal core

## Output Artifacts
- Fully configurable StaticListCompletionProvider plugin
- Configuration form with textarea field
- Validation logic for non-empty values
- Self-contained plugin that manages its own configuration

<details>
<summary>Implementation Notes</summary>

### defaultConfiguration() Implementation
```php
public function defaultConfiguration() {
  return [
    'values' => [],
  ];
}
```

### buildConfigurationForm() Implementation
Create a textarea field:
```php
public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
  $form['values'] = [
    '#type' => 'textarea',
    '#title' => $this->t('Completion values'),
    '#description' => $this->t('Enter one completion value per line.'),
    '#default_value' => implode("\n", $this->configuration['values'] ?? []),
    '#rows' => 5,
    '#required' => TRUE,
  ];
  return $form;
}
```

### validateConfigurationForm() Implementation
Ensure at least one value:
```php
public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
  $values = $form_state->getValue('values');
  $lines = array_filter(array_map('trim', explode("\n", $values)));

  if (empty($lines)) {
    $form_state->setError($form['values'], $this->t('At least one completion value is required.'));
  }
}
```

### submitConfigurationForm() Implementation
Parse textarea and store as array:
```php
public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
  $values = $form_state->getValue('values');
  $lines = array_filter(array_map('trim', explode("\n", $values)));
  $this->configuration['values'] = array_values($lines);
}
```

### Update getCompletions() Method
Change from:
```php
public function getCompletions(array $configuration = []): array {
  return $configuration['values'] ?? [];
}
```

To:
```php
public function getCompletions(array $configuration = []): array {
  return $this->configuration['values'] ?? [];
}
```

### Testing
After implementation, verify:
1. Cache rebuild: `vendor/bin/drush cache:rebuild`
2. Static analysis: `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
3. Plugin instantiation: Ensure plugin can be created with configuration

</details>
