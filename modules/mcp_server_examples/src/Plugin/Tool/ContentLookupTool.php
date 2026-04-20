<?php

declare(strict_types=1);

namespace Drupal\mcp_server_examples\Plugin\Tool;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Drupal\node\NodeInterface;
use Mcp\Server\ClientGateway;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Example tool that looks up a node by ID and returns its title and body.
 */
#[Tool(
  id: 'content_lookup',
  label: new TranslatableMarkup('Content Lookup'),
  description: new TranslatableMarkup('Looks up a Drupal node by ID and returns its title and body.'),
  module_dependencies: ['node'],
)]
final class ContentLookupTool extends ToolPluginBase {

  /**
   * Constructs a ContentLookupTool object.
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
   *
   * Example tools default to enabled so that a freshly installed examples
   * module is immediately usable without extra configuration steps.
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(AccountInterface $account): AccessResultInterface {
    return AccessResult::allowedIfHasPermission($account, 'access content');
  }

  /**
   * {@inheritdoc}
   */
  public function getTools(): array {
    return [
      [
        'id' => 'content_lookup',
        'name' => 'content_lookup',
        'title' => (string) $this->t('Content Lookup'),
        'description' => (string) $this->t('Looks up a Drupal node by ID and returns its title and body.'),
        'inputSchema' => [
          'type' => 'object',
          'properties' => [
            'node_id' => [
              'type' => 'integer',
              'description' => (string) $this->t('The ID of the node to look up.'),
            ],
          ],
          'required' => ['node_id'],
        ],
        'readOnly' => TRUE,
        'destructive' => FALSE,
        'idempotent' => TRUE,
        'openWorld' => FALSE,
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array {
    $node = $this->entityTypeManager
      ->getStorage('node')
      ->load($arguments['node_id'] ?? NULL);

    if (!$node instanceof NodeInterface) {
      return [
        'success' => FALSE,
        'message' => (string) $this->t('Node not found.'),
        'data' => [],
      ];
    }

    if (!$node->access('view', $this->currentUser)) {
      return [
        'success' => FALSE,
        'message' => (string) $this->t('Access denied.'),
        'data' => [],
      ];
    }

    $body = $node->hasField('body') ? ($node->get('body')->value ?? '') : '';

    return [
      'success' => TRUE,
      'message' => (string) $this->t('Node found.'),
      'data' => [
        'title' => $node->label(),
        'body' => $body,
      ],
    ];
  }

}
