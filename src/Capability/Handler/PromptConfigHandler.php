<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\PromptHandlerInterface;

/**
 * Serves the messages of a configured prompt.
 *
 * Prompt content lives in the McpPromptConfig entity. Runtime arguments fill
 * {{ token }} placeholders in any string inside each content block.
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
    return array_map(
      fn (array $message): array => [
        ...$message,
        'content' => $this->applyArguments($message['content'] ?? [], $arguments),
      ],
      $this->messages
    );
  }

  /**
   * Replaces {{ token }} placeholders in every string within a content block.
   *
   * @param array $content
   *   A single content block (for example a text or resource item).
   * @param array $arguments
   *   Client-supplied argument values, keyed by argument machine name.
   *
   * @return array
   *   The content block with its placeholders replaced.
   */
  private function applyArguments(array $content, array $arguments): array {
    array_walk_recursive($content, function (&$value) use ($arguments): void {
      if (is_string($value)) {
        $value = $this->replaceTokens($value, $arguments);
      }
    });
    return $content;
  }

  /**
   * Substitutes {{ token }} placeholders in a single string.
   *
   * A placeholder whose name is not among the supplied arguments is left
   * intact, so an unrecognized token stays visible rather than vanishing.
   *
   * @param string $text
   *   The string to process.
   * @param array $arguments
   *   Client-supplied argument values, keyed by argument machine name.
   *
   * @return string
   *   The string with known placeholders replaced.
   */
  private function replaceTokens(string $text, array $arguments): string {
    return preg_replace_callback(
      '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
      static function (array $matches) use ($arguments): string {
        $name = $matches[1];
        return array_key_exists($name, $arguments)
          ? (string) $arguments[$name]
          : $matches[0];
      },
      $text
    ) ?? $text;
  }

}
