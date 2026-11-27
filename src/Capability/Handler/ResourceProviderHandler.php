<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Plugin\ResourceProviderInterface;
use Drupal\mcp_server\Resource\ResourceContentCache;
use Mcp\Schema\Result\ReadResourceResult;
use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ResourceHandlerInterface;

/**
 * Adapts a ResourceProviderInterface to the SDK ResourceHandlerInterface.
 */
final readonly class ResourceProviderHandler implements ResourceHandlerInterface {

  public function __construct(
    private ResourceProviderInterface $plugin,
    private ResourceContentCache $cache,
    private AccountInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function read(string $uri, ClientGateway $gateway): ReadResourceResult {
    return $this->cache->generate(
      $uri,
      fn() => $this->plugin->checkAccess($uri, $this->currentUser),
      fn() => $this->plugin->getResourceContent($uri),
    );
  }

}
