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
 * Test resource template with a named URI variable and a completion provider.
 *
 * Reuses the same `test_static` argument provider as the prompt fixture so the
 * functional workflow covers shared completion discovery end to end.
 */
#[ResourceTemplateProvider(
  id: 'test_completion_template',
  label: new TranslatableMarkup('Test Completion Resource Template'),
  description: new TranslatableMarkup('A resource template with a completable URI variable.'),
)]
final class TestCompletionResourceTemplate extends ResourceTemplateProviderBase {

  /**
   * The URI template exposed by this provider.
   */
  public const URI_TEMPLATE = 'test://fruit/{fruit}';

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
        'name' => 'Fruit',
        'description' => 'A fruit resource keyed by name.',
        'mimeType' => 'application/json',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getCompletionProviders(string $uri_template): array {
    return [
      'fruit' => [
        [
          'plugin_id' => 'test_static',
          'configuration' => [
            'values' => [
              'blackberry',
              'blueberry',
              'raspberry',
              'strawberry',
            ],
          ],
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getResourceContent(string $uri): ?CacheableResourceContent {
    if (!preg_match('#^test://fruit/(.+)$#', $uri, $matches)) {
      return NULL;
    }

    return CacheableResourceContent::fromArray([
      'uri' => $uri,
      'mimeType' => 'application/json',
      'text' => json_encode(['fruit' => $matches[1]], JSON_THROW_ON_ERROR),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    return AccessResult::allowed();
  }

}
