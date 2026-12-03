<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\ResourceTemplateProvider;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ResourceTemplateProvider;
use Drupal\mcp_server\Plugin\ResourceTemplateProviderBase;
use Drupal\mcp_server\Resource\CacheableResourceContent;

/**
 * Test resource template that loads entities to complete and to read.
 *
 * Both completing the URI variable and reading a resource load the user,
 * which suspends the running fiber on each dispatch path.
 */
#[ResourceTemplateProvider(
  id: 'test_entity_template',
  label: new TranslatableMarkup('Test Entity Resource Template'),
  description: new TranslatableMarkup('A resource template whose variable completion loads entities.'),
)]
final class TestEntityResourceTemplate extends ResourceTemplateProviderBase {

  /**
   * The URI template exposed by this provider.
   */
  public const URI_TEMPLATE = 'test://entity/{id}';

  /**
   * {@inheritdoc}
   */
  public function getUriTemplate(): string {
    return self::URI_TEMPLATE;
  }

  /**
   * {@inheritdoc}
   *
   * Enabled by default so the template is immediately discoverable in tests.
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getResources(): array {
    return [
      [
        'uri' => self::URI_TEMPLATE,
        'name' => 'Entity',
        'description' => 'A user entity keyed by ID.',
        'mimeType' => 'application/json',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getCompletionProviders(string $uri_template): array {
    return [
      'id' => [
        ['plugin_id' => 'test_entity_loading'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getResourceContent(string $uri): ?CacheableResourceContent {
    if (!preg_match('#^test://entity/(\d+)$#', $uri, $matches)) {
      return NULL;
    }

    $storage = $this->entityTypeManager->getStorage('user');
    $storage->resetCache();
    $user = $storage->load($matches[1]);
    if ($user === NULL) {
      return NULL;
    }

    return CacheableResourceContent::fromArray([
      'uri' => $uri,
      'mimeType' => 'application/json',
      'text' => json_encode(['id' => (int) $user->id()], JSON_THROW_ON_ERROR),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    return AccessResult::allowed();
  }

}
