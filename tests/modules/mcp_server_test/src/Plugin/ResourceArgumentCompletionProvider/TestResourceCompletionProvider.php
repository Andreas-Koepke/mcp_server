<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\ResourceArgumentCompletionProvider;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ResourceArgumentCompletionProvider;
use Drupal\mcp_server\Plugin\ResourceArgumentCompletionProviderBase;

/**
 * A test-only resource URI-variable completion provider.
 *
 * Returns a deterministic, prefix-filtered list so the functional workflow can
 * assert exact completion values, total, and hasMore for a `ref/resource`
 * completion request.
 */
#[ResourceArgumentCompletionProvider(
  id: 'test_resource_completion',
  label: new TranslatableMarkup('Test Resource Completion Provider'),
  description: new TranslatableMarkup('Returns a static list of fruits for testing resource completion.'),
)]
final class TestResourceCompletionProvider extends ResourceArgumentCompletionProviderBase {

  /**
   * The fixed suggestion pool, filtered by the current value prefix.
   */
  private const FRUITS = ['blackberry', 'blueberry', 'raspberry', 'strawberry'];

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $current_value, array $configuration): array {
    return array_values(array_filter(
      self::FRUITS,
      static fn(string $fruit): bool => str_starts_with($fruit, $current_value),
    ));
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
