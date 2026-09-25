<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Test-only tool that loads entities, which suspends the running fiber.
 *
 * EntityStorageBase::loadMultiple() suspends with FiberResumeType::Immediate
 * whenever it runs inside a fiber and the IDs are not in the static cache.
 * The IDs come from an entity query, since databases hand out different IDs,
 * and resetting the cache first guarantees the suspend on every call.
 */
#[Tool(
  id: 'test_entity_loading',
  label: new TranslatableMarkup('Entity Loading'),
  description: new TranslatableMarkup('Loads user entities and reports how many were found.'),
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class EntityLoadingTool extends ToolPluginBase {

  /**
   * Constructs an EntityLoadingTool.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    AccountProxyInterface $currentUser,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $currentUser);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition,
  ): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_user'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    $storage = $this->entityTypeManager->getStorage('user');
    $ids = $storage->getQuery()->accessCheck(FALSE)->execute();
    $storage->resetCache();
    return ['loaded' => count($storage->loadMultiple($ids))];
  }

}
