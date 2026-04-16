<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form handler for MCP Tool Configuration entities.
 */
final class McpToolConfigForm extends EntityForm {

  /**
   * Constructs an McpToolConfigForm.
   */
  public function __construct(
    private readonly ToolPluginManager $toolPluginManager,
    EntityTypeManagerInterface $entityTypeManager,
  ) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('plugin.manager.mcp_server.tool'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    $entity = $this->entity;
    if (!$entity instanceof McpToolConfig) {
      return $form;
    }

    $form['mcp_tool_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('MCP Tool Name'),
      '#maxlength' => 255,
      '#default_value' => $entity->label(),
      '#description' => $this->t('The name of this tool as exposed to MCP clients. Also serves as the administrative label.'),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $entity->id(),
      '#machine_name' => [
        'exists' => [$this, 'exist'],
        'source' => ['mcp_tool_name'],
      ],
      '#disabled' => !$entity->isNew(),
    ];

    $form['tool_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Tool Plugin ID'),
      '#default_value' => $entity->get('tool_id'),
      '#required' => TRUE,
      '#description' => $this->t('The ID of the tool to expose (e.g., plugin_id:tool_name)'),
      '#autocomplete_route_name' => 'mcp_server_tool_bridge.tool_autocomplete',
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $entity->get('description'),
      '#description' => $this->t('Override the tool description for AI context.'),
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#default_value' => $entity->status(),
      '#description' => $this->t('When enabled, this tool will be exposed to MCP clients.'),
    ];

    if (!$entity->isNew() && $entity->get('tool_id')) {
      $toolDef = $this->toolPluginManager->getTool($entity->get('tool_id'));
      if ($toolDef) {
        $form['schema_preview'] = [
          '#type' => 'details',
          '#title' => $this->t('Tool Schema'),
          '#open' => FALSE,
          'content' => [
            '#markup' => '<pre>' . htmlspecialchars(print_r($toolDef, TRUE)) . '</pre>',
          ],
        ];
      }
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $toolId = $form_state->getValue('tool_id');
    if ($toolId) {
      $toolDef = $this->toolPluginManager->getTool($toolId);
      if (!$toolDef) {
        $form_state->setErrorByName('tool_id', $this->t('Tool ID "@tool" not found.', [
          '@tool' => $toolId,
        ]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $result = parent::save($form, $form_state);
    $entity = $this->entity;

    $message_args = ['%label' => $entity->label()];
    $message = $result === SAVED_NEW
      ? $this->t('Created new MCP tool configuration %label.', $message_args)
      : $this->t('Updated MCP tool configuration %label.', $message_args);
    $this->messenger()->addStatus($message);

    $form_state->setRedirectUrl($entity->toUrl('collection'));
    return $result;
  }

  /**
   * Checks if an entity with the given ID exists.
   */
  public function exist(string $id): bool {
    $entity = $this->entityTypeManager
      ->getStorage('mcp_tool_config')
      ->getQuery()
      ->condition('id', $id)
      ->accessCheck(FALSE)
      ->execute();
    return (bool) $entity;
  }

}
