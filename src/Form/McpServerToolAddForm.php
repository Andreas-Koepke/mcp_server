<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Mcp\Capability\Tool\NameValidator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Adds a discovered tool plugin to an MCP server entity.
 *
 * The select lists every discovered tool plugin not yet on the server.
 * Mirrors core's block placement flow: picking a tool adds it enabled and
 * lands on the tool edit form, where the exposed name, description
 * override, and plugin settings are configured.
 */
final class McpServerToolAddForm extends FormBase {

  /**
   * The server entity being edited, set from the route in buildForm().
   */
  private McpServer $server;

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
    return 'mcp_server_tool_add_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?McpServer $mcp_server = NULL): array {
    if (!$mcp_server instanceof McpServer) {
      throw new NotFoundHttpException();
    }
    $this->server = $mcp_server;

    $options = [];
    foreach ($this->toolPluginManager->getDefinitions() as $plugin_id => $definition) {
      if ($this->server->hasTool($plugin_id)) {
        continue;
      }
      $options[$plugin_id] = $this->t('@label (@id)', [
        '@label' => (string) $definition->label,
        '@id' => $plugin_id,
      ]);
    }
    asort($options);

    if ($options === []) {
      $form['empty'] = [
        '#markup' => $this->t('All discovered tool plugins have already been added to this server.'),
      ];
      return $form;
    }

    $form['tool_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Tool'),
      '#description' => $this->t('The tool plugin to expose on the %label server.', ['%label' => $this->server->label()]),
      '#options' => $options,
      '#required' => TRUE,
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add and configure'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $tool_id = (string) $form_state->getValue('tool_id');
    if ($this->server->hasTool($tool_id)) {
      $form_state->setErrorByName('tool_id', (string) $this->t('The tool is already on this server.'));
      return;
    }
    // The SDK refuses invalid wire names at registration time; fail early
    // here instead of silently dropping the tool when the server builds.
    if (!(new NameValidator())->isValid($tool_id)) {
      $form_state->setErrorByName('tool_id', (string) $this->t('The plugin ID %id is not a valid MCP tool name, so it cannot be exposed over the wire.', ['%id' => $tool_id]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $tool_id = (string) $form_state->getValue('tool_id');
    $this->server->addTool($tool_id)->save();

    $this->messenger()->addStatus($this->t('Added the %tool tool to the %label server. Configure it below.', [
      '%tool' => $tool_id,
      '%label' => $this->server->label(),
    ]));
    $form_state->setRedirect('mcp_server.tool_edit', [
      'mcp_server' => $this->server->id(),
      'tool_id' => $tool_id,
    ]);
  }

}
