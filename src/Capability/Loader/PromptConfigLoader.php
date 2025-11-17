<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Loader;

use Drupal\mcp_server\McpBridgeService;
use Mcp\Capability\Registry\Loader\LoaderInterface;
use Mcp\Capability\Registry\ReferenceRegistryInterface;
use Mcp\Schema\Prompt;
use Mcp\Schema\PromptArgument;
use Psr\Log\LoggerInterface;

/**
 * Custom loader for registering prompts from Drupal configuration.
 *
 * This loader bypasses the SDK's reflection-based argument discovery and
 * creates Prompt objects directly from configuration, properly exposing
 * argument descriptions and metadata.
 */
final class PromptConfigLoader implements LoaderInterface {

  /**
   * Constructs a PromptConfigLoader.
   *
   * @param \Drupal\mcp_server\McpBridgeService $mcpBridge
   *   The MCP bridge service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   */
  public function __construct(
    private readonly McpBridgeService $mcpBridge,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function load(ReferenceRegistryInterface $registry): void {
    $enabled_prompts = $this->mcpBridge->getEnabledPrompts();

    foreach ($enabled_prompts as $prompt_data) {
      try {
        // Create PromptArgument objects from configuration.
        $arguments = [];
        foreach ($prompt_data['arguments'] ?? [] as $arg) {
          $arguments[] = new PromptArgument(
            name: $arg['name'],
            description: $arg['description'] ?? NULL,
            required: $arg['required'] ?? FALSE,
          );
        }

        // Create Prompt object with all metadata from configuration.
        $prompt = new Prompt(
          name: $prompt_data['name'],
          description: $prompt_data['description'] ?? NULL,
          arguments: $arguments,
          icons: NULL,
          meta: $prompt_data['title'] ? ['title' => $prompt_data['title']] : NULL,
        );

        // Handler that returns messages from configuration.
        $handler = fn(array $args = []) => $prompt_data['messages'] ?? [];

        // Register prompt with the registry.
        $registry->registerPrompt($prompt, $handler, [], TRUE);

        $this->logger->debug(
          "Registered prompt {$prompt_data['name']} from configuration"
        );
      }
      catch (\Throwable $e) {
        $this->logger->error(
          'Failed to register prompt @name: @message',
          [
            '@name' => $prompt_data['name'],
            '@message' => $e->getMessage(),
          ]
        );
      }
    }
  }

}
