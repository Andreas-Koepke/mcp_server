<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Handler;

use Mcp\Capability\Completion\ProviderInterface;
use Mcp\Exception\PromptGetException;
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
   * @param array<string, \Mcp\Capability\Completion\ProviderInterface> $completionProviders
   *   Completion providers keyed by argument machine name. An argument with a
   *   provider only accepts values the provider lists as completions.
   */
  public function __construct(
    private array $messages,
    private array $completionProviders = [],
  ) {}

  /**
   * {@inheritdoc}
   */
  public function get(array $arguments, ClientGateway $gateway): mixed {
    $this->validateArguments($arguments);
    return array_reduce(
      $this->messages,
      function (array $messages, array $message) use ($arguments): array {
        foreach ($message['content'] ?? [] as $content) {
          $messages[] = [
            'role' => $message['role'],
            'content' => $this->applyArguments($content, $arguments),
          ];
        }
        return $messages;
      },
      []
    );
  }

  /**
   * Rejects argument values that fall outside their completion provider's set.
   *
   * Arguments without a completion provider accept free-form text by design, so
   * only provider-backed arguments are constrained. The supplied value must be
   * an exact member of the provider's completions for that value.
   *
   * @param array $arguments
   *   Client-supplied argument values, keyed by argument machine name.
   *
   * @throws \Mcp\Exception\PromptGetException
   *   When a supplied value is not among its provider's completions.
   */
  private function validateArguments(array $arguments): void {
    foreach ($this->completionProviders as $name => $provider) {
      if (!array_key_exists($name, $arguments)) {
        continue;
      }
      assert($provider instanceof ProviderInterface);
      $value = (string) $arguments[$name];
      if (!in_array($value, $provider->getCompletions($value), TRUE)) {
        throw new PromptGetException(sprintf(
          'The value "%s" is not valid for argument "%s".',
          $value,
          $name,
        ));
      }
    }
  }

  /**
   * Replaces {{ token }} placeholders in every string within a content item.
   *
   * @param array $content
   *   A single typed content item.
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
