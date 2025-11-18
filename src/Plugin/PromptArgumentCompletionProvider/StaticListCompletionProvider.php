<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin\PromptArgumentCompletionProvider;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Annotation\PromptArgumentCompletionProvider;
use Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderBase;

/**
 * Provides completions from a static list of values.
 */
#[PromptArgumentCompletionProvider(
  id: 'static_list',
  label: new TranslatableMarkup('Static list'),
  description: new TranslatableMarkup('Provides completions from a static list of values configured per argument.'),
)]
final class StaticListCompletionProvider extends PromptArgumentCompletionProviderBase {

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $current_value, array $configuration): array {
    $values = $configuration['values'] ?? [];
    if (empty($current_value)) {
      return $values;
    }
    return array_values(array_filter(
      $values,
      fn($value) => str_starts_with($value, $current_value)
    ));
  }

}
