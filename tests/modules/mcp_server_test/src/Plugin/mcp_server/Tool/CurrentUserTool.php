<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

/**
 * Test-only tool that reports the account a tool call executes as.
 *
 * The `permitted` flag stands in for a permission-gated tool: it is TRUE only
 * when the acting account holds `administer site configuration`.
 */
#[Tool(
  id: 'test_current_user',
  label: new TranslatableMarkup('Current User'),
  description: new TranslatableMarkup('Reports the acting user ID, name, and whether they may administer site configuration.'),
  readOnly: TRUE,
  destructive: FALSE,
  idempotent: TRUE,
  openWorld: FALSE,
)]
final class CurrentUserTool extends ToolPluginBase {

  /**
   * {@inheritdoc}
   */
  protected function defaultConfiguration(): array {
    return [
      'enabled' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    return [
      'uid' => (int) $this->currentUser->id(),
      'name' => $this->currentUser->getAccountName(),
      'permitted' => $this->currentUser->hasPermission('administer site configuration'),
    ];
  }

}
