<?php

declare(strict_types=1);

namespace Drupal\mcp_server_ui\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\ResourceProviderManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a unified form for configuring resource provider plugins.
 *
 * This form displays all available Resource Provider plugins with
 * checkboxes to enable them and allows each plugin to provide its own
 * configuration form elements.
 */
final class ResourceProviderSettingsForm extends ResourcePluginSettingsFormBase {

  /**
   * Constructs a ResourceProviderSettingsForm.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typedConfigManager
   *   The typed config manager service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   * @param \Drupal\mcp_server\Plugin\ResourceProviderManager $resourceProviderManager
   *   The Resource Provider plugin manager.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    TypedConfigManagerInterface $typedConfigManager,
    ModuleHandlerInterface $moduleHandler,
    private readonly ResourceProviderManager $resourceProviderManager,
  ) {
    parent::__construct($configFactory, $typedConfigManager, $moduleHandler);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('module_handler'),
      $container->get('plugin.manager.mcp_server.resource_provider'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_resource_provider_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getPluginManager(): DefaultPluginManager {
    return $this->resourceProviderManager;
  }

  /**
   * {@inheritdoc}
   */
  protected function getConfigName(): string {
    return 'mcp_server.resource_providers';
  }

  /**
   * {@inheritdoc}
   */
  protected function getCacheTagsToInvalidate(): array {
    return ['mcp_server:resource_providers'];
  }

  /**
   * {@inheritdoc}
   */
  protected function getEnableCheckboxTitle(): TranslatableMarkup {
    return $this->t('Enable this resource provider');
  }

}
