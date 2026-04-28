<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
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
    EntityTypeManagerInterface $entityTypeManager,
  ) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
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

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $entity->id(),
      '#machine_name' => [
        'exists' => [$this, 'exist'],
      ],
      '#disabled' => !$entity->isNew(),
      '#description' => $this->t(
        'Unique machine name. Becomes the MCP wire name as %prefix<machine_name>.',
        ['%prefix' => 'tool_api.'],
      ),
      '#element_validate' => [[$this, 'validateMachineName']],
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

    return $form;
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
   * Validates the machine name against MCP NameValidator rules.
   *
   * @param array $element
   *   The form element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function validateMachineName(
    array &$element,
    FormStateInterface $form_state,
  ): void {
    $value = $element['#value'] ?? '';
    if ($value !== '' && !preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', (string) $value)) {
      $form_state->setError(
        $element,
        $this->t('The machine name must match %pattern.', [
          '%pattern' => '^[a-zA-Z0-9_-]{1,64}$',
        ]),
      );
    }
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
