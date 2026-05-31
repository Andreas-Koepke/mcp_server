<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\PromptHandlerInterface;

/**
 * Serves the static messages of a configured prompt.
 *
 * Prompt content lives entirely in the McpPromptConfig entity, so the handler
 * ignores runtime arguments and returns the stored message templates verbatim.
 */
final readonly class PromptConfigHandler implements PromptHandlerInterface {

  /**
   * Constructs a PromptConfigHandler.
   *
   * @param array $messages
   *   The message templates from the prompt configuration entity.
   */
  public function __construct(
    private array $messages,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function get(array $arguments, ClientGateway $gateway): mixed {
    return $this->messages;
  }

}
