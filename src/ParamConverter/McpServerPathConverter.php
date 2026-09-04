<?php

declare(strict_types=1);

namespace Drupal\mcp_server\ParamConverter;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\ParamConverter\ParamConverterInterface;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\Routing\Route;

/**
 * Upcasts {mcp_server} route slugs to McpServer entities by endpoint path.
 *
 * Resolves by the entity's "path" property rather than its ID, so the
 * public URL is decoupled from the machine name. Only enabled, non-default
 * servers match: disabled servers and unknown paths return NULL, which the
 * routing system turns into a 404. The default server's path is dormant —
 * it is served exclusively at the base path by mcp_server.handle.
 */
final class McpServerPathConverter implements ParamConverterInterface {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function convert($value, $definition, $name, array $defaults): ?McpServer {
    if (!is_string($value) || $value === '') {
      return NULL;
    }
    $default_id = $this->configFactory
      ->get('mcp_server.settings')
      ->get('default_server');
    $servers = $this->entityTypeManager
      ->getStorage('mcp_server')
      ->loadByProperties(['path' => $value, 'status' => TRUE]);
    // Duplicate paths can only come from hand-edited config imports;
    // degrade deterministically rather than failing the request.
    ksort($servers);
    foreach ($servers as $server) {
      if ($server instanceof McpServer && $server->id() !== $default_id) {
        return $server;
      }
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function applies($definition, $name, Route $route): bool {
    return ($definition['type'] ?? NULL) === 'mcp_server_path';
  }

}
