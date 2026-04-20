<?php

declare(strict_types=1);

namespace Drupal\mcp_server_ui\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\ResourceTemplateProviderManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a unified form for configuring resource template provider plugins.
 *
 * This form displays all available resource template provider plugins with
 * checkboxes to enable them and allows each plugin to provide its own
 * configuration form elements.
 */
final class ResourceTemplateProviderSettingsForm extends ResourcePluginSettingsFormBase {

  /**
   * Constructs a ResourceTemplateProviderSettingsForm.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typedConfigManager
   *   The typed config manager service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   * @param \Drupal\mcp_server\Plugin\ResourceTemplateProviderManager $resourceTemplateProviderManager
   *   The resource template provider plugin manager.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    TypedConfigManagerInterface $typedConfigManager,
    ModuleHandlerInterface $moduleHandler,
    private readonly ResourceTemplateProviderManager $resourceTemplateProviderManager,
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
      $container->get('plugin.manager.mcp_server.resource_template_provider'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_resource_template_provider_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getPluginManager(): DefaultPluginManager {
    return $this->resourceTemplateProviderManager;
  }

  /**
   * {@inheritdoc}
   */
  protected function getConfigName(): string {
    return 'mcp_server.resource_template_providers';
  }

  /**
   * {@inheritdoc}
   */
  protected function getCacheTagsToInvalidate(): array {
    return ['mcp_server:discovery'];
  }

  /**
   * {@inheritdoc}
   */
  protected function getEnableCheckboxTitle(): TranslatableMarkup {
    return $this->t('Enable this resource plugin');
  }

}
