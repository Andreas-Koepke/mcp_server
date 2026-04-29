<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\PluginBase;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for Tool plugins.
 *
 * Provides common functionality and helper methods for tool plugins
 * that expose functionality through the MCP protocol.
 */
abstract class ToolPluginBase extends PluginBase implements ToolPluginInterface, ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * The MCP-compatible derivative separator.
   *
   * Overrides PluginBase::DERIVATIVE_SEPARATOR so getBaseId() and
   * getDerivativeId() recognize derivative IDs encoded with `.` by
   * DotDerivativeDiscoveryDecorator.
   */
  public const DERIVATIVE_SEPARATOR = DotDerivativeDiscoveryDecorator::SEPARATOR;

  /**
   * The current user service.
   */
  protected AccountProxyInterface $currentUser;

  /**
   * Constructs a ToolPluginBase object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user service.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    AccountProxyInterface $currentUser,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->currentUser = $currentUser;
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
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(): TranslatableMarkup {
    return $this->pluginDefinition['label'];
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): ?TranslatableMarkup {
    return $this->pluginDefinition['description'] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getDependencies(): array {
    return $this->pluginDefinition['module_dependencies'] ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function checkAccess(AccountInterface $account): AccessResultInterface {
    return AccessResult::allowed();
  }

  /**
   * {@inheritdoc}
   */
  public function checkToolAccess(string $toolId, AccountInterface $account): AccessResultInterface {
    return $this->checkAccess($account);
  }

  /**
   * {@inheritdoc}
   *
   * The factory supplies the input schema to the SDK builder via the
   * `inputSchema:` keyword, which takes precedence over this accessor.
   */
  public function getInputSchema(): ?array {
    return NULL;
  }

  /**
   * {@inheritdoc}
   *
   * The factory supplies the output schema to the SDK builder via the
   * `outputSchema:` keyword, which takes precedence over this accessor.
   */
  public function getOutputSchema(): ?array {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getRegistration(): ToolRegistration {
    $definition = $this->getPluginDefinition();

    return new ToolRegistration(
      mcpName: $this->getPluginId(),
      description: (string) ($definition['description'] ?? ''),
      inputSchema: $definition['inputSchema'] ?? [],
      pluginId: $this->getBaseId(),
      title: isset($definition['label']) ? (string) $definition['label'] : NULL,
      configEntity: NULL,
      outputSchema: $definition['outputSchema'] ?? NULL,
      annotations: [
        'readOnly' => $definition['readOnly'] ?? FALSE,
        'destructive' => $definition['destructive'] ?? TRUE,
        'idempotent' => $definition['idempotent'] ?? FALSE,
        'openWorld' => $definition['openWorld'] ?? TRUE,
      ],
    );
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
   * Subclasses can override this method to provide plugin-specific default
   * configuration values.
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
   * Builds configuration form elements for this plugin.
   *
   * Subclasses can override this method to provide plugin-specific
   * configuration options in the unified settings form.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   *
   * @return array
   *   The modified form array with plugin configuration elements.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    return $form;
  }

  /**
   * Validates the configuration form.
   *
   * Subclasses can override this method to provide plugin-specific validation
   * logic for configuration form elements.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state): void {
    // No validation by default.
  }

  /**
   * Handles submission of the configuration form.
   *
   * Subclasses can override this method to process submitted configuration
   * values before they are saved.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    // No additional processing by default.
  }

}
