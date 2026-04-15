<?php

declare(strict_types=1);

namespace Drupal\mcp_server_ui\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Settings form for MCP Server configuration.
 */
final class McpServerSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['mcp_server.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_ui_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('mcp_server.settings');

    $form['server_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Server name'),
      '#default_value' => $config->get('server_name'),
      '#required' => TRUE,
    ];

    $form['server_version'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Server version'),
      '#default_value' => $config->get('server_version'),
      '#required' => TRUE,
    ];

    $form['pagination_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Pagination limit'),
      '#default_value' => $config->get('pagination_limit'),
      '#required' => TRUE,
      '#min' => 1,
      '#max' => 1000,
    ];

    $form['session_ttl'] = [
      '#type' => 'number',
      '#title' => $this->t('Session TTL'),
      '#default_value' => $config->get('session_ttl'),
      '#required' => TRUE,
      '#min' => 60,
      '#description' => $this->t('Session time-to-live in seconds.'),
    ];

    $form['pending'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Pending request settings'),
      '#tree' => TRUE,
    ];

    $form['pending']['poll_interval_ms'] = [
      '#type' => 'number',
      '#title' => $this->t('Poll interval'),
      '#default_value' => $config->get('pending.poll_interval_ms'),
      '#required' => TRUE,
      '#min' => 50,
      '#description' => $this->t('Poll interval in milliseconds.'),
    ];

    $form['pending']['sampling_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Sampling timeout'),
      '#default_value' => $config->get('pending.sampling_timeout'),
      '#required' => TRUE,
      '#min' => 1,
      '#description' => $this->t('Sampling timeout in seconds.'),
    ];

    $form['pending']['elicitation_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Elicitation timeout'),
      '#default_value' => $config->get('pending.elicitation_timeout'),
      '#required' => TRUE,
      '#min' => 1,
      '#description' => $this->t('Elicitation timeout in seconds.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('mcp_server.settings')
      ->set('server_name', $form_state->getValue('server_name'))
      ->set('server_version', $form_state->getValue('server_version'))
      ->set('pagination_limit', (int) $form_state->getValue('pagination_limit'))
      ->set('session_ttl', (int) $form_state->getValue('session_ttl'))
      ->set('pending.poll_interval_ms', (int) $form_state->getValue(['pending', 'poll_interval_ms']))
      ->set('pending.sampling_timeout', (int) $form_state->getValue(['pending', 'sampling_timeout']))
      ->set('pending.elicitation_timeout', (int) $form_state->getValue(['pending', 'elicitation_timeout']))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
