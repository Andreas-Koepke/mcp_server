<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Plugin\ResourceTemplateProviderInterface;
use Drupal\mcp_server\Resource\ResourceContentCache;
use Mcp\Schema\Content\BlobResourceContents;
use Mcp\Schema\Content\TextResourceContents;
use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ResourceTemplateHandlerInterface;

/**
 * Adapts a ResourceTemplateProviderInterface plugin to the SDK.
 *
 * Implements the SDK's ResourceTemplateHandlerInterface.
 */
final readonly class ResourceTemplateProviderHandler implements ResourceTemplateHandlerInterface {

  public function __construct(
    private ResourceTemplateProviderInterface $plugin,
    private ResourceContentCache $cache,
    private AccountInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function read(string $uri, array $variables, ClientGateway $gateway): TextResourceContents|BlobResourceContents {
    $content = $this->cache->generate(
      $uri,
      fn() => $this->plugin->checkAccess($uri, $this->currentUser),
      fn() => $this->plugin->getResourceContent($uri),
    );
    // SDK contents retain _meta independently of the resource descriptor.
    return isset($content['text'])
      ? TextResourceContents::fromArray($content)
      : BlobResourceContents::fromArray($content);
  }

}
