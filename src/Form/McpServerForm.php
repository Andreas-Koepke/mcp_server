<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Add/edit form for MCP server entities.
 *
 * Every server defines an endpoint path. Which server answers at the base
 * path instead is a site-wide choice made on the module's Settings tab;
 * when editing that default server, the path field explains that the path
 * is dormant for as long as the server stays the default.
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

    $form['path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Endpoint path'),
      '#description' => $this->t('Sub-path this server answers at. Lowercase letters, numbers, underscores, and hyphens only; must be unique across MCP servers.'),
      '#default_value' => $server->getPath(),
      '#field_prefix' => $this->basePath . '/',
      '#maxlength' => 255,
      '#required' => TRUE,
    ];
    if (!$server->isNew() && $server->isDefaultServer()) {
      $form['path']['#description'] = [
        'base' => [
          '#markup' => $form['path']['#description'],
        ],
        'default_notice' => [
          '#prefix' => '<br><strong>',
          '#suffix' => '</strong>',
          '#markup' => $this->t('This server is currently the default server and answers at %base. This path is not used for as long as it remains the default. The default server is chosen on the <a href=":url">Settings</a> tab.', [
            '%base' => $this->basePath,
            ':url' => Url::fromRoute('mcp_server.settings')->toString(),
          ]),
        ],
      ];
    }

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
    $server = $this->entity;
    assert($server instanceof McpServer);

    // A disabled default would 404 the base path and break the STDIO
    // transport; the way to retire a default is to pick another one on the
    // Settings tab, mirroring the delete protection.
    if (!$server->isNew()
      && $server->isDefaultServer()
      && !$form_state->getValue('status')
    ) {
      $form_state->setErrorByName('status', (string) $this->t('The default server cannot be disabled. Choose another default server on the Settings tab first.'));
    }

    $path = trim((string) $form_state->getValue('path'), "/ \t");
    if ($path === '') {
      $form_state->setErrorByName('path', (string) $this->t('The endpoint path is required.'));
      return;
    }
    if (!preg_match('/^[a-z0-9_-]+$/', $path)) {
      $form_state->setErrorByName('path', (string) $this->t('The endpoint path must contain only lowercase letters, numbers, underscores, and hyphens.'));
      return;
    }

    $storage = $this->entityTypeManager->getStorage('mcp_server');
    foreach ($storage->loadMultiple() as $existing) {
      if ($existing instanceof McpServer
        && $existing->id() !== $form_state->getValue('id')
        && $existing->getPath() === $path
      ) {
        $form_state->setErrorByName('path', (string) $this->t('The endpoint path %path is already used by the %label server.', [
          '%path' => $path,
          '%label' => $existing->label(),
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
    $server
      ->setPath(trim((string) $form_state->getValue('path')))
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
