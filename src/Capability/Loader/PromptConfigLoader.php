<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Loader;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\mcp_server\Entity\McpPromptConfig;
use Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderManager;
use Mcp\Capability\Registry\Loader\LoaderInterface;
use Mcp\Capability\RegistryInterface;
use Mcp\Schema\Prompt;
use Mcp\Schema\PromptArgument;
use Psr\Log\LoggerInterface;

/**
 * Custom loader for registering prompts from Drupal configuration.
 *
 * This loader bypasses the SDK's reflection-based argument discovery
 * and creates Prompt objects directly from configuration, properly
 * exposing argument descriptions and metadata.
 */
final class PromptConfigLoader implements LoaderInterface {

  /**
   * Constructs a PromptConfigLoader.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderManager $completionProviderManager
   *   The completion provider plugin manager.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly LoggerInterface $logger,
    private readonly PromptArgumentCompletionProviderManager $completionProviderManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function load(RegistryInterface $registry): void {
    $configs = $this->loadEnabledPromptConfigs();

    foreach ($configs as $config) {
      try {
        $this->registerPrompt($registry, $config);
      }
      catch (\Throwable $e) {
        $this->logger->error(
          'Failed to register prompt @name: @message',
          [
            '@name' => $config->id(),
            '@message' => $e->getMessage(),
          ]
        );
      }
    }
  }

  /**
   * Loads all enabled prompt configuration entities.
   *
   * @return \Drupal\mcp_server\Entity\McpPromptConfig[]
   *   Array of enabled prompt config entities.
   */
  private function loadEnabledPromptConfigs(): array {
    try {
      $storage = $this->entityTypeManager
        ->getStorage('mcp_prompt_config');
      $entities = $storage->loadByProperties(['status' => TRUE]);

      return array_filter(
        $entities,
        static fn($entity) => $entity instanceof McpPromptConfig,
      );
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to load prompt configs: @message',
        ['@message' => $e->getMessage()]
      );
      return [];
    }
  }

  /**
   * Registers a single prompt config entity with the registry.
   */
  private function registerPrompt(
    RegistryInterface $registry,
    McpPromptConfig $config,
  ): void {
    $prompt_name = (string) $config->id();
    $raw_arguments = $config->getArguments();

    $arguments = array_map(
      static fn(array $arg) => new PromptArgument(
        name: $arg['machine_name'],
        description: $arg['description'] ?? NULL,
        required: $arg['required'] ?? FALSE,
      ),
      $raw_arguments,
    );

    $title = $config->getTitle();
    $prompt = new Prompt(
      name: $prompt_name,
      description: $config->getDescription(),
      arguments: $arguments,
      icons: NULL,
      meta: $title ? ['title' => $title] : NULL,
    );

    $messages = $config->getMessages();
    $handler = static fn(array $args = []) => $messages;

    $completion_providers = $this->buildCompletionProviders(
      $raw_arguments
    );

    $registry->registerPrompt(
      $prompt,
      $handler,
      $completion_providers,
      TRUE,
    );

    $this->logger->debug(
      "Registered prompt {$prompt_name} from configuration"
    );
  }

  /**
   * Builds completion providers for prompt arguments.
   *
   * @param array $arguments
   *   The raw argument definitions from config.
   *
   * @return array
   *   Array mapping argument names to completion provider
   *   instances.
   */
  private function buildCompletionProviders(array $arguments): array {
    $completion_providers = [];

    foreach ($arguments as $arg) {
      if (empty($arg['completion_providers'])) {
        continue;
      }

      $providers_for_arg = array_filter(array_map(
        fn(array $provider_config) => $this
          ->createProviderAdapter($provider_config, $arg['machine_name']),
        $arg['completion_providers'],
      ));

      if (empty($providers_for_arg)) {
        continue;
      }

      $completion_providers[$arg['machine_name']] =
        count($providers_for_arg) === 1
          ? reset($providers_for_arg)
          : new ChainedCompletionProvider($providers_for_arg);
    }

    return $completion_providers;
  }

  /**
   * Creates a single provider adapter, returning NULL on failure.
   */
  private function createProviderAdapter(
    array $provider_config,
    string $arg_name,
  ): ?PluginProviderAdapter {
    try {
      $plugin = $this->completionProviderManager->createInstance(
        $provider_config['plugin_id'],
        $provider_config['configuration'] ?? [],
      );

      return new PluginProviderAdapter(
        $plugin,
        $provider_config['configuration'] ?? [],
      );
    }
    catch (\Throwable $e) {
      $this->logger->warning(
        'Failed to instantiate completion provider "@plugin_id" for argument "@arg": @message',
        [
          '@plugin_id' => $provider_config['plugin_id'],
          '@arg' => $arg_name,
          '@message' => $e->getMessage(),
        ]
      );
      return NULL;
    }
  }

}
