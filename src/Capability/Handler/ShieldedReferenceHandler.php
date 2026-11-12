<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Drupal\mcp_server\Capability\FiberShield;
use Mcp\Server\Capability\Registry\ElementReference;
use Mcp\Server\Capability\Registry\ReferenceHandlerInterface;

/**
 * Shields tools/call, prompts/get and resources/read from Drupal's suspends.
 *
 * The SDK routes those three requests through the reference handler, so one
 * decorator covers them. See FiberShield for what goes wrong without it.
 * completion/complete does not pass through here; ShieldedCompletionProvider
 * covers that path.
 *
 * The SDK passes nested JSON objects in arguments as \stdClass. Drupal tool,
 * prompt and resource plugins expect arrays at every level, so this converts
 * them before dispatch.
 */
final readonly class ShieldedReferenceHandler implements ReferenceHandlerInterface {

  /**
   * Constructs a ShieldedReferenceHandler.
   *
   * @param \Mcp\Server\Capability\Registry\ReferenceHandlerInterface $inner
   *   The reference handler doing the actual dispatch.
   */
  public function __construct(
    private ReferenceHandlerInterface $inner,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function handle(ElementReference $reference, array $arguments): mixed {
    $arguments = array_map(self::objectsToArrays(...), $arguments);
    return FiberShield::run(fn (): mixed => $this->inner->handle($reference, $arguments));
  }

  /**
   * Converts \stdClass values to arrays, at every level.
   *
   * Other objects, such as the session the SDK passes in the arguments, stay
   * as they are.
   */
  private static function objectsToArrays(mixed $value): mixed {
    if ($value instanceof \stdClass) {
      $value = get_object_vars($value);
    }
    return is_array($value) ? array_map(self::objectsToArrays(...), $value) : $value;
  }

}
