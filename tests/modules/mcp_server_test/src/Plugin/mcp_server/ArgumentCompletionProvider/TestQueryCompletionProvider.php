<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\ArgumentCompletionProvider;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ArgumentCompletionProvider;
use Drupal\mcp_server\Plugin\ArgumentCompletionProviderBase;

/**
 * A test-only completion provider that simulates an entity query.
 */
#[ArgumentCompletionProvider(
  id: 'test_query',
  label: new TranslatableMarkup('Test Query Provider'),
  description: new TranslatableMarkup('Simulates an entity query provider for testing.'),
)]
final class TestQueryCompletionProvider extends ArgumentCompletionProviderBase {

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $argument_value, array $context = []): array {
    // Return mock URLs to satisfy existing test assertions.
    return [
      'http://example.com/node/1',
      'http://example.com/node/2',
    ];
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
