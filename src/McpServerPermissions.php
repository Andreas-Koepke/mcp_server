<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Generates one endpoint-access permission per MCP server entity.
 *
 * Servers exist precisely to expose different tool sets to different
 * audiences, so endpoint access is granted per server rather than through
 * a blanket permission. Each permission carries its server entity as a
 * config dependency, so deleting a server strips the permission from any
 * roles holding it.
 */
final class McpServerPermissions implements ContainerInjectionInterface {

  use StringTranslationTrait;

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('entity_type.manager'));
  }

  /**
   * Returns an "access <id> mcp server" permission per server entity.
   *
   * @return array<string, array<string, mixed>>
   *   Permission definitions keyed by permission name.
   */
  public function serverPermissions(): array {
    $servers = $this->entityTypeManager
      ->getStorage('mcp_server')
      ->loadMultiple();
    return array_reduce(
      array_filter($servers, static fn($server) => $server instanceof McpServer),
      fn(array $permissions, McpServer $server): array => $permissions + [
        $server->accessPermission() => [
          'title' => $this->t('Access the %label MCP server', [
            '%label' => $server->label(),
          ]),
          'description' => $this->t("Reach this server's MCP endpoint over HTTP."),
          'restrict access' => TRUE,
          'dependencies' => ['config' => [$server->getConfigDependencyName()]],
        ],
      ],
      [],
    );
  }

}
