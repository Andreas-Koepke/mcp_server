<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginBase;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\UnchangingCacheableDependencyTrait;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for Resource Provider plugins.
 *
 * Provides common functionality for plugins that enumerate concrete MCP
 * resources and supply their content.
 *
 * The resource list is cached permanently by default, like resource content
 * without cacheability metadata. Override the cache methods when the list
 * can change.
 */
abstract class ResourceProviderBase extends PluginBase implements ResourceProviderInterface, ContainerFactoryPluginInterface {

  use StringTranslationTrait;
  use UnchangingCacheableDependencyTrait;

  /**
   * Encoded derivative separator matching WireSafeDerivativeDiscoveryDecorator.
   */
  public const DERIVATIVE_SEPARATOR = WireSafeDerivativeDiscoveryDecorator::SEPARATOR;

  /**
   * The typed plugin definition.
   *
   * @var \Drupal\mcp_server\Definition\ResourceProviderDefinition
   */
  protected $pluginDefinition;

  /**
   * Constructs a ResourceProviderBase object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param \Drupal\mcp_server\Definition\ResourceProviderDefinition $plugin_definition
   *   The typed plugin definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user service.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    protected readonly AccountProxyInterface $currentUser,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->configuration = $configuration + $this->defaultConfiguration();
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
    // @phpstan-ignore new.static
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getResourceType(): string {
    return $this->pluginDefinition->id();
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(): TranslatableMarkup {
    return $this->pluginDefinition->label;
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): ?TranslatableMarkup {
    return $this->pluginDefinition->description;
  }

  /**
   * {@inheritdoc}
   */
  public function getDependencies(): array {
    return $this->pluginDefinition->module_dependencies;
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    // Default implementation denies access - subclasses must override.
    return AccessResult::forbidden('Resource access not implemented');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfiguration(): array {
    return $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration): void {
    $this->configuration = $configuration + $this->defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function isEnabled(): bool {
    return $this->configuration['enabled'] ?? FALSE;
  }

  /**
   * Provides default configuration for this plugin.
   *
   * @return array
   *   The default configuration array.
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => FALSE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state): void {
    // No validation by default.
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    // No additional processing by default.
  }

}
