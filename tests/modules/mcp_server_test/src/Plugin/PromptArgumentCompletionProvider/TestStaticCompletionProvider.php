<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\PromptArgumentCompletionProvider;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\PromptArgumentCompletionProvider;
use Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderBase;

/**
 * A test-only completion provider that returns a static list of values.
 */
#[PromptArgumentCompletionProvider(
  id: 'test_static',
  label: new TranslatableMarkup('Test Static Provider'),
  description: new TranslatableMarkup('Returns a static list of values for testing.'),
)]
final class TestStaticCompletionProvider extends PromptArgumentCompletionProviderBase {

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $argument_value, array $context = []): array {
    $values = $this->configuration['values'] ?? ['apple', 'banana', 'cherry'];
    return array_values(array_filter($values, fn($v) => str_starts_with($v, $argument_value)));
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {}

}
