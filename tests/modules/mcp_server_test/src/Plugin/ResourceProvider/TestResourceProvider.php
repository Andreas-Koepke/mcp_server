<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\ResourceProvider;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ResourceProvider;
use Drupal\mcp_server\Plugin\ResourceProviderBase;

/**
 * Fixed test resource provider used by ResourceProviderRegistrationTest.
 *
 * Configuration keys:
 * - `forbid` (bool): when TRUE, checkAccess() returns forbidden.
 * - `missing` (bool): when TRUE, getResourceContent() returns NULL for the
 *   known URI, simulating a not-found resource.
 */
#[ResourceProvider(
  id: 'test_resource',
  label: new TranslatableMarkup('Test Resource'),
  description: new TranslatableMarkup('A fixed test resource used by ResourceProviderRegistrationTest.'),
)]
final class TestResourceProvider extends ResourceProviderBase {

  /**
   * The URI advertised by this test provider.
   */
  public const URI = 'test://hello';

  /**
   * {@inheritdoc}
   */
  public function getResources(): array {
    return [
      [
        'uri' => self::URI,
        'name' => 'Hello',
        'description' => 'Fixed test resource.',
        'mimeType' => 'application/json',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getResourceContent(string $uri): ?array {
    if ($uri !== self::URI) {
      return NULL;
    }
    if (!empty($this->configuration['missing'])) {
      return NULL;
    }
    return [
      'uri' => $uri,
      'mimeType' => 'application/json',
      'text' => '{"hello":"world"}',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    if ($uri !== self::URI) {
      return AccessResult::forbidden();
    }
    return !empty($this->configuration['forbid'])
      ? AccessResult::forbidden()
      : AccessResult::allowed();
  }

}
