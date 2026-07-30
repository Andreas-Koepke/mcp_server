<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Confirms removing a tool from an MCP server entity.
 */
final class McpServerToolRemoveForm extends ConfirmFormBase {

  /**
   * The server entity being edited, set from the route in buildForm().
   */
  private McpServer $server;

  /**
   * The tool plugin ID being removed, set from the route in buildForm().
   */
  private string $toolId = '';

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_tool_remove_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?McpServer $mcp_server = NULL, string $tool_id = ''): array {
    if (!$mcp_server instanceof McpServer || !$mcp_server->hasTool($tool_id)) {
      throw new NotFoundHttpException();
    }
    $this->server = $mcp_server;
    $this->toolId = $tool_id;

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Remove the %tool tool from the %label server?', [
      '%tool' => $this->toolId,
      '%label' => $this->server->label(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): TranslatableMarkup {
    return $this->t('The tool will no longer be exposed to MCP clients on this server. Other servers are not affected.');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('entity.mcp_server.tools', [
      'mcp_server' => $this->server->id(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->server->removeTool($this->toolId)->save();

    $this->messenger()->addStatus($this->t('Removed the %tool tool from the %label server.', [
      '%tool' => $this->toolId,
      '%label' => $this->server->label(),
    ]));
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
