<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ToolHandlerInterface;

/**
 * Hands a tool plugin its arguments as arrays at every level.
 *
 * The SDK keeps the JSON types of tools/call arguments, so a nested object
 * arrives as \stdClass. Drupal tool plugins expect arrays. Handlers found
 * through McpServerFactory::addDiscovery() are not wrapped: the SDK casts
 * their arguments to each parameter's declared type.
 */
final readonly class ArrayArgumentsToolHandler implements ToolHandlerInterface {

  /**
   * Constructs an ArrayArgumentsToolHandler.
   *
   * @param \Mcp\Server\Handler\ToolHandlerInterface $tool
   *   The tool plugin that runs the call.
   */
  public function __construct(
    private ToolHandlerInterface $tool,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function execute(array $arguments, ClientGateway $gateway): mixed {
    return $this->tool->execute(self::objectsToArrays($arguments), $gateway);
  }

  /**
   * Converts \stdClass values to arrays, at every level.
   *
   * The SDK's own Mcp\Schema\Json::objectsToArrays() is internal.
   */
  private static function objectsToArrays(mixed $value): mixed {
    if ($value instanceof \stdClass) {
      $value = get_object_vars($value);
    }
    return is_array($value) ? array_map(self::objectsToArrays(...), $value) : $value;
  }

}
