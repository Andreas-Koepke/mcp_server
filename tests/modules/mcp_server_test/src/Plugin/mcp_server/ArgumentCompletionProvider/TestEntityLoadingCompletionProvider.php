<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\ArgumentCompletionProvider;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ArgumentCompletionProvider;
use Drupal\mcp_server\Plugin\ArgumentCompletionProviderBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Test-only completion provider that loads entities to build its values.
 *
 * Loading suspends the running fiber the same way EntityLoadingTool does, on
 * the completion/complete path the reference handler never sees.
 */
#[ArgumentCompletionProvider(
  id: 'test_entity_loading',
  label: new TranslatableMarkup('Test Entity Loading Provider'),
  description: new TranslatableMarkup('Completes user IDs by loading the user entities.'),
)]
final class TestEntityLoadingCompletionProvider extends ArgumentCompletionProviderBase {

  /**
   * Constructs a TestEntityLoadingCompletionProvider.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $argument_value, array $context = []): array {
    $storage = $this->entityTypeManager->getStorage('user');
    $ids = $storage->getQuery()->accessCheck(FALSE)->sort('uid')->execute();
    $storage->resetCache();
    $loaded = array_map(strval(...), array_keys($storage->loadMultiple($ids)));
    return array_values(array_filter($loaded, fn(string $id) => str_starts_with($id, $argument_value)));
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
