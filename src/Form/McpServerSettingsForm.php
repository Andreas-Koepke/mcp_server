<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Global MCP server settings: the default server and pending coordination.
 *
 * The default server answers at the MCP base path (/mcp); its own endpoint
 * path is dormant while it holds that role. Everything per-server lives on
 * the McpServer entities instead.
 */
final class McpServerSettingsForm extends ConfigFormBase {

  /**
   * The entity type manager, set in create().
   */
  private EntityTypeManagerInterface $serverEntityTypeManager;

  /**
   * The MCP base path (the mcp_server.base_path container parameter).
   */
  private string $basePath = '/mcp';

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->serverEntityTypeManager = $container->get('entity_type.manager');
    $base_path = $container->getParameter('mcp_server.base_path');
    if (is_string($base_path) && $base_path !== '') {
      $instance->basePath = $base_path;
    }
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['mcp_server.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('mcp_server.settings');

    $options = [];
    $servers = $this->serverEntityTypeManager
      ->getStorage('mcp_server')
      ->loadByProperties(['status' => TRUE]);
    ksort($servers);
    foreach ($servers as $server) {
      if ($server instanceof McpServer) {
        $options[$server->id()] = $this->t('@label (@endpoint)', [
          '@label' => (string) $server->label(),
          '@endpoint' => $this->basePath . '/' . $server->getPath(),
        ]);
      }
    }

    if ($options === []) {
      $form['no_servers'] = [
        '#markup' => $this->t('No enabled MCP servers exist yet. <a href=":url">Add a server</a> first.', [
          ':url' => '/admin/config/services/mcp-server/add',
        ]),
      ];
      return parent::buildForm($form, $form_state);
    }

    $form['default_server'] = [
      '#type' => 'select',
      '#title' => $this->t('Default server'),
      '#description' => $this->t('The server answering at the base path %base. Its own endpoint path is not used for as long as it holds this role.', ['%base' => $this->basePath]),
      '#options' => $options,
      '#default_value' => $config->get('default_server'),
      '#required' => TRUE,
    ];

    $form['pending'] = [
      '#type' => 'details',
      '#title' => $this->t('Pending request coordination'),
      '#description' => $this->t('Timing for asynchronous request/response coordination, shared by all servers.'),
      '#open' => FALSE,
    ];
    $form['pending']['poll_interval_ms'] = [
      '#type' => 'number',
      '#title' => $this->t('Poll interval (milliseconds)'),
      '#description' => $this->t('How often to check for responses when awaiting completion.'),
      '#default_value' => $config->get('pending.poll_interval_ms') ?? 300,
      '#min' => 10,
      '#max' => 10000,
      '#required' => TRUE,
    ];
    $form['pending']['sampling_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Sampling timeout (seconds)'),
      '#description' => $this->t('Maximum time to wait for sampling responses.'),
      '#default_value' => $config->get('pending.sampling_timeout') ?? 25,
      '#min' => 1,
      '#max' => 3600,
      '#required' => TRUE,
    ];
    $form['pending']['elicitation_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Elicitation timeout (seconds)'),
      '#description' => $this->t('Maximum time to wait for elicitation responses.'),
      '#default_value' => $config->get('pending.elicitation_timeout') ?? 600,
      '#min' => 1,
      '#max' => 3600,
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('mcp_server.settings')
      ->set('default_server', (string) $form_state->getValue('default_server'))
      ->set('pending.poll_interval_ms', (int) $form_state->getValue('poll_interval_ms'))
      ->set('pending.sampling_timeout', (int) $form_state->getValue('sampling_timeout'))
      ->set('pending.elicitation_timeout', (int) $form_state->getValue('elicitation_timeout'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
