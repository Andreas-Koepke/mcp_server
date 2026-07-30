<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformState;
use Drupal\Core\Plugin\PluginFormInterface;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Plugin\ToolPluginInterface;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Edits the per-server configuration of a tool on an MCP server entity.
 *
 * Always offers the enabled toggle; when the tool plugin implements
 * PluginFormInterface its configuration form is embedded as a subform, so
 * richer tools get per-server settings without any changes here.
 */
final class McpServerToolEditForm extends FormBase {

  /**
   * The server entity being edited, set from the route in buildForm().
   */
  private McpServer $server;

  /**
   * The tool plugin ID being edited, set from the route in buildForm().
   */
  private string $toolId = '';

  /**
   * The tool plugin, instantiated with the stored configuration.
   */
  private ?ToolPluginInterface $plugin = NULL;

  public function __construct(
    private readonly ToolPluginManager $toolPluginManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('plugin.manager.mcp_server.tool'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_tool_edit_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?McpServer $mcp_server = NULL, string $tool_id = ''): array {
    if (!$mcp_server instanceof McpServer) {
      throw new NotFoundHttpException();
    }
    $configuration = $mcp_server->getToolConfiguration($tool_id);
    if ($configuration === NULL) {
      throw new NotFoundHttpException();
    }
    $this->server = $mcp_server;
    $this->toolId = $tool_id;

    $definitions = $this->toolPluginManager->getDefinitions();
    $definition = $definitions[$tool_id] ?? NULL;
    if ($definition !== NULL) {
      $form['info'] = [
        '#markup' => '<p><strong>' . (string) $definition->label . '</strong> (' . $tool_id . ')<br>' . (string) $definition->description . '</p>',
      ];
      try {
        $plugin = $this->toolPluginManager->createInstance(
          $tool_id,
          $configuration + ['enabled' => TRUE],
        );
        if ($plugin instanceof ToolPluginInterface) {
          $this->plugin = $plugin;
        }
      }
      catch (\Exception) {
        // Fall through to the missing-plugin message below.
      }
    }
    if ($definition === NULL || $this->plugin === NULL) {
      $form['missing'] = [
        '#markup' => '<p>' . $this->t('The %id tool plugin is missing; its providing module may be uninstalled. You can remove it from this server.', ['%id' => $tool_id]) . '</p>',
      ];
    }

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#description' => $this->t('Disabled tools stay on the server but are not exposed to MCP clients.'),
      '#default_value' => $configuration['enabled'] ?? TRUE,
    ];

    if ($this->plugin instanceof PluginFormInterface) {
      $form['settings'] = [
        '#type' => 'details',
        '#title' => $this->t('Tool settings'),
        '#open' => TRUE,
        '#tree' => TRUE,
      ];
      $subform_state = SubformState::createForSubform($form['settings'], $form, $form_state);
      $form['settings'] += $this->plugin->buildConfigurationForm($form['settings'], $subform_state);
    }

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    if ($this->plugin instanceof PluginFormInterface && isset($form['settings'])) {
      $subform_state = SubformState::createForSubform($form['settings'], $form, $form_state);
      $this->plugin->validateConfigurationForm($form['settings'], $subform_state);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $configuration = $this->server->getToolConfiguration($this->toolId) ?? [];

    if ($this->plugin instanceof PluginFormInterface && isset($form['settings'])) {
      $subform_state = SubformState::createForSubform($form['settings'], $form, $form_state);
      $this->plugin->submitConfigurationForm($form['settings'], $subform_state);
      $configuration = $this->plugin->getConfiguration();
    }

    $configuration['enabled'] = (bool) $form_state->getValue('enabled');
    $this->server->addTool($this->toolId, $configuration)->save();

    $this->messenger()->addStatus($this->t('Updated the %tool tool on the %label server.', [
      '%tool' => $this->toolId,
      '%label' => $this->server->label(),
    ]));
    $form_state->setRedirect('entity.mcp_server.tools', [
      'mcp_server' => $this->server->id(),
    ]);
  }

}
