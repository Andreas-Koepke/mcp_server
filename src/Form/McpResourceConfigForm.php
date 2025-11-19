<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mcp_server\Entity\McpResourceConfig;
use Drupal\mcp_server\Plugin\ResourceTemplateManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for creating/editing MCP Resource Configurations.
 */
final class McpResourceConfigForm extends EntityForm {

  /**
   * Constructs a McpResourceConfigForm.
   */
  public function __construct(
    private readonly ResourceTemplateManager $resourceTemplateManager,
    ModuleHandlerInterface $moduleHandler,
    EntityTypeManagerInterface $entityTypeManager,
  ) {
    $this->moduleHandler = $moduleHandler;
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('plugin.manager.mcp_resource_template'),
      $container->get('module_handler'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    $entity = $this->entity;

    if (!$entity instanceof McpResourceConfig) {
      return $form;
    }

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#maxlength' => 255,
      '#default_value' => $entity->label(),
      '#description' => $this->t('Human-readable name for this resource configuration.'),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $entity->id(),
      '#machine_name' => [
        'exists' => [$this, 'exist'],
        'source' => ['label'],
      ],
      '#disabled' => !$entity->isNew(),
    ];

    // Get available resource template plugins.
    $plugin_options = [];
    $definitions = $this->resourceTemplateManager->getDefinitions();
    foreach ($definitions as $plugin_id => $definition) {
      $plugin_options[$plugin_id] = $definition['label'];
    }

    $form['resource_template_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Resource Template'),
      '#options' => $plugin_options,
      '#default_value' => $entity->getResourceTemplateId(),
      '#required' => TRUE,
      '#description' => $this->t('Select the resource template plugin.'),
      '#ajax' => [
        'callback' => '::updatePluginFields',
        'wrapper' => 'plugin-details-wrapper',
      ],
    ];

    // Container for plugin details (description, dependencies).
    $form['plugin_details'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'plugin-details-wrapper'],
    ];

    $selected_plugin = $form_state->getValue('resource_template_id') ?? $entity->getResourceTemplateId();
    if ($selected_plugin && isset($definitions[$selected_plugin])) {
      $plugin_def = $definitions[$selected_plugin];

      $form['plugin_details']['description'] = [
        '#type' => 'item',
        '#title' => $this->t('Description'),
        '#markup' => $plugin_def['description'] ?? '',
      ];

      $dependencies = $plugin_def['dependencies'] ?? [];
      $unmet = array_filter($dependencies, fn($m) => !$this->moduleHandler->moduleExists($m));

      $dep_list = [];
      foreach ($dependencies as $module) {
        $status = $this->moduleHandler->moduleExists($module) ? '✓' : '✗';
        $dep_list[] = "{$status} {$module}";
      }

      if (!empty($dep_list)) {
        $form['plugin_details']['dependencies'] = [
          '#type' => 'item',
          '#title' => $this->t('Module Dependencies'),
          '#markup' => implode('<br>', $dep_list),
        ];
      }

      if (!empty($unmet)) {
        $form['plugin_details']['dependency_warning'] = [
          '#type' => 'item',
          '#markup' => '<div class="messages messages--warning">' .
          $this->t('⚠️ Missing required modules: @modules', [
            '@modules' => implode(', ', $unmet),
          ]) . '</div>',
        ];
      }
    }

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#default_value' => $entity->status(),
    ];

    return $form;
  }

  /**
   * AJAX callback to update plugin detail fields.
   */
  public function updatePluginFields(array &$form, FormStateInterface $form_state): array {
    return $form['plugin_details'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $plugin_id = $form_state->getValue('resource_template_id');
    $definitions = $this->resourceTemplateManager->getDefinitions();

    if (!isset($definitions[$plugin_id])) {
      $form_state->setErrorByName('resource_template_id', $this->t('Invalid resource template selected.'));
      return;
    }

    // Check dependencies if enabling.
    if ($form_state->getValue('status')) {
      $dependencies = $definitions[$plugin_id]['dependencies'] ?? [];
      $unmet = array_filter($dependencies, fn($m) => !$this->moduleHandler->moduleExists($m));

      if (!empty($unmet)) {
        $form_state->setErrorByName('status', $this->t(
          'Cannot enable resource: missing required modules (@modules)',
          ['@modules' => implode(', ', $unmet)]
        ));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $entity = $this->entity;
    assert($entity instanceof McpResourceConfig);

    // Populate description and dependencies from plugin definition.
    $plugin_id = $entity->getResourceTemplateId();
    $definitions = $this->resourceTemplateManager->getDefinitions();
    if (isset($definitions[$plugin_id])) {
      $entity->set('description', (string) ($definitions[$plugin_id]['description'] ?? ''));
      $entity->set('module_dependencies', $definitions[$plugin_id]['dependencies'] ?? []);
    }

    $status = $entity->save();

    $message_args = ['%label' => $entity->label()];
    $message = $status === SAVED_NEW
      ? $this->t('Created new MCP resource configuration %label.', $message_args)
      : $this->t('Updated MCP resource configuration %label.', $message_args);

    $this->messenger()->addStatus($message);
    $form_state->setRedirectUrl($entity->toUrl('collection'));

    return $status;
  }

  /**
   * Checks if a config entity with the given ID exists.
   */
  public function exist(string $id): bool {
    $entity = $this->entityTypeManager
      ->getStorage('mcp_resource_config')
      ->getQuery()
      ->condition('id', $id)
      ->accessCheck(FALSE)
      ->execute();
    return !empty($entity);
  }

}
