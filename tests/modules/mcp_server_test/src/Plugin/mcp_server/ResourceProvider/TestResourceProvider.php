<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\ResourceProvider;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\ResourceProvider;
use Drupal\mcp_server\Plugin\ResourceProviderBase;
use Drupal\mcp_server\Resource\CacheableResourceContent;
use Symfony\Component\DependencyInjection\ContainerInterface;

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
   * Constructs a TestResourceProvider.
   *
   * @param array $configuration
   *   Plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service for call-count tracking.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    EntityTypeManagerInterface $entityTypeManager,
    AccountProxyInterface $currentUser,
    private readonly StateInterface $state,
  ) {
    parent::__construct(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $entityTypeManager,
      $currentUser,
    );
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
    // Tests set the options through state: mcp_server builds every provider
    // with its default configuration (#3585964).
    return new static(
      $container->get('state')->get('test_resource.configuration', []) + $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('current_user'),
      $container->get('state'),
    );
  }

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
  public function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
      'forbid' => FALSE,
      'missing' => FALSE,
      'max_age' => NULL,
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
    if (!empty($this->configuration['missing'])) {
      return NULL;
    }
    $this->state->set(
      'test_resource.get_content_call_count',
      ($this->state->get('test_resource.get_content_call_count', 0)) + 1,
    );
    $content = [
      'uri' => $uri,
      'mimeType' => 'application/json',
      'text' => '{"hello":"world"}',
    ];
    $metadata = new CacheableMetadata();
    $maxAge = $this->configuration['max_age'] ?? NULL;
    if ($maxAge !== NULL) {
      $metadata->setCacheMaxAge((int) $maxAge);
    }
    return CacheableResourceContent::fromArray($content, $metadata);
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
