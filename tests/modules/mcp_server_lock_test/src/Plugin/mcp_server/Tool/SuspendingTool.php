<?php

declare(strict_types=1);

namespace Drupal\mcp_server_lock_test\Plugin\mcp_server\Tool;

use Drupal\Core\Database\Connection;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A test tool that sends progress before it returns.
 *
 * The SDK answers a suspended tool call with a streamed response, so the
 * session lock must be held until that response is sent. The test sets
 * $inTransaction before the call and reads $completed afterwards; both are
 * static because the plugin instance is built inside the server.
 */
#[Tool(
  id: 'test_suspending',
  label: new TranslatableMarkup('Suspending'),
  description: new TranslatableMarkup('Suspends its Fiber, then finishes when resumed.'),
  inputSchema: [
    'type' => 'object',
    'properties' => [],
  ],
)]
final class SuspendingTool extends ToolPluginBase {

  /**
   * Whether to suspend inside a transaction that is rolled back on resume.
   */
  public static bool $inTransaction = FALSE;

  /**
   * Whether the tool resumed and returned.
   */
  public static bool $completed = FALSE;

  /**
   * The database connection the transaction is opened on.
   */
  private Connection $database;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->database = $container->get('database');
    return $instance;
  }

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
    $transaction = self::$inTransaction ? $this->database->startTransaction() : NULL;
    $gateway->progress(1.0);
    $transaction?->rollBack();
    self::$completed = TRUE;
    return [
      'success' => TRUE,
      'message' => 'Suspending tool finished',
    ];
  }

}
