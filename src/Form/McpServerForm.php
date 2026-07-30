<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Add/edit form for MCP server entities.
 *
 * The endpoint path field is hidden while "Default server" is checked: the
 * default server owns the base path itself, so a sub-path would be
 * meaningless. Unchecking default on the current default server is not
 * offered — promote another server instead — which keeps the base path
 * claimed at all times.
 */
final class McpServerForm extends EntityForm {

  /**
   * The MCP base path (the mcp_server.base_path container parameter).
   */
  private string $basePath = '/mcp';

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $base_path = $container->getParameter('mcp_server.base_path');
    if (is_string($base_path) && $base_path !== '') {
      $instance->basePath = $base_path;
    }
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    $server = $this->entity;
    assert($server instanceof McpServer);

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#description' => $this->t('Also reported as the server name in the MCP initialize handshake.'),
      '#default_value' => $server->label(),
      '#maxlength' => 255,
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $server->id(),
      '#machine_name' => [
        'exists' => [McpServer::class, 'load'],
        'source' => ['label'],
      ],
      '#disabled' => !$server->isNew(),
    ];

    $is_current_default = !$server->isNew() && $server->isDefaultServer();
    $form['is_default'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Default server'),
      '#description' => $is_current_default
        ? $this->t('This is the default server, answering at %path. To move the default, mark another server as default instead.', ['%path' => $this->basePath])
        : $this->t('The default server answers at %path. Checking this demotes the current default server.', ['%path' => $this->basePath]),
      '#default_value' => $server->isDefaultServer(),
      '#disabled' => $is_current_default,
    ];

    $form['path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Endpoint path'),
      '#description' => $this->t('Sub-path this server answers at. Lowercase letters, numbers, underscores, and hyphens only; must be unique across MCP servers.'),
      '#default_value' => $server->getPath(),
      '#field_prefix' => $this->basePath . '/',
      '#maxlength' => 255,
      '#states' => [
        'visible' => [
          ':input[name="is_default"]' => ['checked' => FALSE],
        ],
      ],
    ];

    $form['server_version'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Server version'),
      '#description' => $this->t('The version reported in the MCP initialize handshake.'),
      '#default_value' => $server->getServerVersion(),
      '#maxlength' => 255,
      '#required' => TRUE,
    ];

    $form['server_instructions'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Server instructions'),
      '#description' => $this->t('Optional guidance returned to clients at the initialize handshake, describing how to use this server.'),
      '#default_value' => $server->getServerInstructions(),
      '#rows' => 4,
    ];

    $form['pagination_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Pagination limit'),
      '#description' => $this->t('Maximum number of items to return in paginated responses.'),
      '#default_value' => $server->getPaginationLimit(),
      '#min' => 1,
      '#max' => 1000,
      '#required' => TRUE,
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#description' => $this->t('Disabled servers return 404 at their endpoint.'),
      '#default_value' => $server->status(),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    if ($form_state->getValue('is_default')) {
      // A disabled default would 404 the base path and break the STDIO
      // transport; the way to retire a default is to promote another
      // server, mirroring the delete protection.
      if (!$form_state->getValue('status')) {
        $form_state->setErrorByName('status', (string) $this->t('The default server cannot be disabled. Mark another server as default first.'));
      }
      return;
    }

    $path = trim((string) $form_state->getValue('path'), "/ \t");
    if ($path === '') {
      $form_state->setErrorByName('path', (string) $this->t('The endpoint path is required for non-default servers.'));
      return;
    }
    if (!preg_match('/^[a-z0-9_-]+$/', $path)) {
      $form_state->setErrorByName('path', (string) $this->t('The endpoint path must contain only lowercase letters, numbers, underscores, and hyphens.'));
      return;
    }

    $storage = $this->entityTypeManager->getStorage('mcp_server');
    foreach ($storage->loadMultiple() as $server) {
      if ($server instanceof McpServer
        && $server->id() !== $form_state->getValue('id')
        && $server->getPath() === $path
      ) {
        $form_state->setErrorByName('path', (string) $this->t('The endpoint path %path is already used by the %label server.', [
          '%path' => $path,
          '%label' => $server->label(),
        ]));
        return;
      }
    }

    $form_state->setValue('path', $path);
  }

  /**
   * {@inheritdoc}
   */
  public function buildEntity(array $form, FormStateInterface $form_state): EntityInterface {
    $server = parent::buildEntity($form, $form_state);
    assert($server instanceof McpServer);

    // Normalize form scalar types onto the typed entity properties.
    $is_default = (bool) $form_state->getValue('is_default');
    $server
      ->setDefaultServer($is_default)
      ->setPath($is_default ? NULL : trim((string) $form_state->getValue('path')))
      ->setStatus((bool) $form_state->getValue('status'))
      ->set('pagination_limit', (int) $form_state->getValue('pagination_limit'));

    return $server;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $server = $this->entity;
    assert($server instanceof McpServer);
    $result = $server->save();

    $this->messenger()->addStatus(match ($result) {
      SAVED_NEW => $this->t('Created the %label MCP server.', ['%label' => $server->label()]),
      default => $this->t('Updated the %label MCP server.', ['%label' => $server->label()]),
    });

    $form_state->setRedirectUrl($server->toUrl('collection'));
    return $result;
  }

}
