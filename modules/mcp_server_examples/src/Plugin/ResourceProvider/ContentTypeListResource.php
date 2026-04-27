<?php

declare(strict_types=1);

namespace Drupal\mcp_server_examples\Plugin\ResourceProvider;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ResourceProvider;
use Drupal\mcp_server\Plugin\ResourceProviderBase;
use Drupal\mcp_server\Resource\CacheableResourceContent;
use Drupal\node\Entity\NodeType;

/**
 * Exposes the list of node content types as a single concrete MCP resource.
 */
#[ResourceProvider(
  id: 'content_type_list',
  label: new TranslatableMarkup('Content Type List'),
  description: new TranslatableMarkup('Exposes the list of node content types defined on the site as a single MCP resource.'),
  module_dependencies: ['node'],
)]
final class ContentTypeListResource extends ResourceProviderBase {

  /**
   * The URI advertised by this provider.
   */
  private const URI = 'drupal://content-types';

  /**
   * {@inheritdoc}
   */
  public function getResources(): array {
    return [
      [
        'uri' => self::URI,
        'name' => 'content_type_list',
        'description' => 'List of node content types available on this site.',
        'mimeType' => 'application/json',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   *
   * @return \Drupal\mcp_server\Resource\CacheableResourceContent|null
   *   The resource content or NULL.
   */
  public function getResourceContent(string $uri): ?CacheableResourceContent {
    if ($uri !== self::URI) {
      return NULL;
    }

    $storage = $this->entityTypeManager->getStorage('node_type');
    $bundles = array_map(
      static fn(NodeType $type): array => [
        'id' => $type->id(),
        'label' => (string) $type->label(),
        'description' => $type->getDescription() ?: '',
      ],
      array_values($storage->loadMultiple()),
    );
    usort(
      $bundles,
      static fn(array $a, array $b): int => strcmp($a['id'], $b['id']),
    );

    $content = [
      'uri' => self::URI,
      'mimeType' => 'application/json',
      'text' => json_encode(
        $bundles,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
      ),
    ];
    return CacheableResourceContent::fromArray(
      $content,
      (new CacheableMetadata())
        ->addCacheTags(['node_type_list'])
        ->addCacheContexts(['user.permissions']),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    if ($uri !== self::URI) {
      return AccessResult::forbidden();
    }
    return AccessResult::allowedIfHasPermission($account, 'access content')
      ->addCacheTags(['node_type_list'])
      ->addCacheContexts(['user']);
  }

}
