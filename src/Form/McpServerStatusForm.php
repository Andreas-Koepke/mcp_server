<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\mcp_server\Entity\McpServer;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Confirms enabling or disabling an MCP server entity.
 *
 * One form serves both entity.mcp_server.enable and .disable; the route's
 * "enable" default picks the direction. Disabling the default server is
 * refused — it would 404 the base path and break the STDIO transport;
 * choose another default server on the Settings tab first.
 */
final class McpServerStatusForm extends ConfirmFormBase {

  /**
   * The server entity being toggled, set from the route in buildForm().
   */
  private McpServer $server;

  /**
   * Whether this confirmation enables (TRUE) or disables (FALSE).
   */
  private bool $enable = TRUE;

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'mcp_server_status_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?McpServer $mcp_server = NULL, bool $enable = TRUE): array {
    if (!$mcp_server instanceof McpServer) {
      throw new NotFoundHttpException();
    }
    if (!$enable && $mcp_server->isDefaultServer()) {
      throw new AccessDeniedHttpException('The default MCP server cannot be disabled. Choose another default server on the Settings tab first.');
    }
    $this->server = $mcp_server;
    $this->enable = $enable;

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->enable
      ? $this->t('Enable the %label server?', ['%label' => $this->server->label()])
      : $this->t('Disable the %label server?', ['%label' => $this->server->label()]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): TranslatableMarkup {
    return $this->enable
      ? $this->t('The server will start answering at its endpoint.')
      : $this->t('The server will return 404 at its endpoint and its tools will not be available to MCP clients.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText(): TranslatableMarkup {
    return $this->enable ? $this->t('Enable') : $this->t('Disable');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('entity.mcp_server.collection');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->server->setStatus($this->enable)->save();

    $this->messenger()->addStatus($this->enable
      ? $this->t('Enabled the %label server.', ['%label' => $this->server->label()])
      : $this->t('Disabled the %label server.', ['%label' => $this->server->label()]));
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
