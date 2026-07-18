<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\mcp_server\Cache\DrupalDiscoveryCache;
use Drupal\mcp_server\Capability\Handler\PromptConfigHandler;
use Drupal\mcp_server\Capability\Handler\ResourceProviderHandler;
use Drupal\mcp_server\Capability\Handler\ResourceTemplateProviderHandler;
use Drupal\mcp_server\Capability\Loader\ChainedCompletionProvider;
use Drupal\mcp_server\Capability\Loader\PluginProviderAdapter;
use Drupal\mcp_server\Entity\McpPromptConfig;
use Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderManager;
use Drupal\mcp_server\Plugin\ResourceArgumentCompletionProviderManager;
use Drupal\mcp_server\Plugin\ResourceProviderManager;
use Drupal\mcp_server\Plugin\ResourceTemplateProviderManager;
use Drupal\mcp_server\Plugin\ToolPluginInterface;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server\Resource\ResourceContentCache;
use Mcp\Capability\Discovery\CachedDiscoverer;
use Mcp\Capability\Discovery\Discoverer;
use Mcp\Capability\Registry\Loader\DiscoveryLoader;
use Mcp\Capability\Tool\NameValidator;
use Mcp\Schema\Prompt;
use Mcp\Schema\PromptArgument;
use Mcp\Schema\ResourceDefinition;
use Mcp\Schema\ResourceTemplate;
use Mcp\Schema\Tool;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server;
use Mcp\Server\Builder;
use Mcp\Server\Session\SessionStoreInterface;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * Factory for building configured MCP Server instances.
 *
 * Tool plugins implement ToolHandlerInterface and are registered with the
 * SDK builder as the handler for their tool, so the SDK's ReferenceHandler
 * dispatches CallToolRequest directly to the plugin.
 */
final class McpServerFactory {

  /**
   * Constructs an McpServerFactory.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Psr\EventDispatcher\EventDispatcherInterface $eventDispatcher
   *   The event dispatcher (PSR-14, for the SDK builder).
   * @param \Mcp\Server\Session\SessionStoreInterface $sessionStore
   *   The session store.
   * @param \Drupal\mcp_server\Plugin\ToolPluginManager $toolPluginManager
   *   The tool plugin manager.
   * @param \Drupal\mcp_server\Plugin\ResourceProviderManager $resourceProviderManager
   *   The resource provider plugin manager.
   * @param \Drupal\mcp_server\Plugin\ResourceTemplateProviderManager $resourceTemplateProviderManager
   *   The resource template provider plugin manager.
   * @param \Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderManager $completionProviderManager
   *   The completion provider plugin manager.
   * @param \Drupal\mcp_server\Plugin\ResourceArgumentCompletionProviderManager $resourceCompletionProviderManager
   *   The resource URI-variable completion provider plugin manager.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user.
   * @param \Psr\Container\ContainerInterface $container
   *   The service container.
   * @param \Drupal\mcp_server\Resource\ResourceContentCache $resourceContentCache
   *   The resource content cache service.
   * @param \Drupal\Core\Cache\CacheBackendInterface $discoveryCache
   *   The discovery cache backend (cache.discovery).
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler, for the instructions alter hook.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerInterface $logger,
    private readonly EventDispatcherInterface $eventDispatcher,
    private readonly SessionStoreInterface $sessionStore,
    private readonly ToolPluginManager $toolPluginManager,
    private readonly ResourceProviderManager $resourceProviderManager,
    private readonly ResourceTemplateProviderManager $resourceTemplateProviderManager,
    private readonly PromptArgumentCompletionProviderManager $completionProviderManager,
    private readonly ResourceArgumentCompletionProviderManager $resourceCompletionProviderManager,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AccountProxyInterface $currentUser,
    private readonly ContainerInterface $container,
    private readonly ResourceContentCache $resourceContentCache,
    private readonly CacheBackendInterface $discoveryCache,
    private readonly ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * Registers a directory for attribute discovery.
   *
   * Called via service definition method calls in ServiceProviderBase::alter():
   * @code
   * $container
   *   ->getDefinition('mcp_server.server.factory')
   *   ->addMethodCall('addDiscovery', [__DIR__, self::DISCOVERY_PATHS]);
   * @endcode
   *
   * @param string $basePath
   *   The base directory path.
   * @param string[] $scanDirs
   *   Sub-directories to scan, relative to $basePath.
   */
  public function addDiscovery(string $basePath, array $scanDirs): void {
    $this->discoveries[] = ['basePath' => $basePath, 'scanDirs' => $scanDirs];
  }

  /**
   * Registered discovery configurations.
   *
   * @var array<int, array{basePath: string, scanDirs: string[]}>
   */
  private array $discoveries = [];

  /**
   * Creates a configured MCP Server instance.
   *
   * @return \Mcp\Server
   *   The configured MCP server.
   */
  public function create(): Server {
    $config = $this->configFactory->get('mcp_server.settings');
    $server_name = $config->get('server_name') ?: 'Drupal MCP Server';
    $server_version = $config->get('server_version') ?: '1.0.0';
    $pagination_limit = $this->normalizePaginationLimit(
      $config->get('pagination_limit')
    );
    $instructions = $this->buildInstructions($config);

    $builder = Server::builder()
      ->setServerInfo($server_name, $server_version)
      ->setInstructions($instructions)
      ->setPaginationLimit($pagination_limit)
      ->setLogger($this->logger)
      ->setEventDispatcher($this->eventDispatcher)
      ->setSession($this->sessionStore)
      ->setContainer($this->container);

    $this->registerTools($builder);
    $this->registerPrompts($builder);
    $this->registerResources($builder);
    $this->registerResourceProviders($builder);

    // Register attribute-discovered tools from modules that called
    // addDiscovery().
    if ($this->discoveries !== []) {
      $discoverer = new CachedDiscoverer(
        new Discoverer($this->logger),
        new DrupalDiscoveryCache($this->discoveryCache),
        $this->logger,
      );
      foreach ($this->discoveries as $discovery) {
        $builder->addLoader(new DiscoveryLoader(
          basePath: $discovery['basePath'],
          scanDirs: $discovery['scanDirs'],
          excludeDirs: [],
          discoverer: $discoverer,
        ));
      }
    }

    try {
      return $builder->build();
    }
    catch (\Exception $e) {
      $this->logger->error(
        'MCP Server build failed: @message | @trace',
        [
          '@message' => $e->getMessage(),
          '@trace' => $e->getTraceAsString(),
        ]
      );
      throw $e;
    }
  }

  /**
   * Registers tools from ToolPluginManager.
   *
   * Each tool plugin acts as its own ToolHandlerInterface, so the SDK's
   * ReferenceHandler dispatches CallToolRequest directly to the plugin.
   */
  private function registerTools(Builder $builder): void {
    $seen = [];
    // The SDK rejects names that fail NameValidator at registration time.
    // Skip them with a warning to avoid aborting the whole server build.
    $name_validator = new NameValidator();

    foreach ($this->toolPluginManager->getDefinitions() as $plugin_id => $definition) {
      try {
        $plugin = $this->toolPluginManager->createInstance($plugin_id);
        if (!$plugin instanceof ToolPluginInterface) {
          continue;
        }
        if (!$plugin->isEnabled()) {
          continue;
        }

        $name = $definition->id();
        if (!$name_validator->isValid($name)) {
          $this->logger->warning(
            'Skipping tool "@name" from plugin "@id": name is not valid per MCP NameValidator.',
            ['@name' => $name, '@id' => $plugin_id]
          );
          continue;
        }
        if (isset($seen[$name])) {
          $this->logger->warning(
            'Duplicate MCP tool name "@name" from plugin "@new" ignored; already registered by "@existing".',
            [
              '@name' => $name,
              '@new' => $plugin_id,
              '@existing' => $seen[$name],
            ]
          );
          continue;
        }
        $seen[$name] = $plugin_id;

        $annotations = new ToolAnnotations(
          readOnlyHint: $definition->readOnly,
          destructiveHint: $definition->destructive,
          idempotentHint: $definition->idempotent,
          openWorldHint: $definition->openWorld,
        );

        $tool = new Tool(
          name: $name,
          title: (string) $definition->label,
          inputSchema: $this->normalizeObjectSchema($definition->inputSchema),
          description: (string) $definition->description,
          annotations: $annotations,
          outputSchema: $definition->outputSchema,
        );
        $builder->add($tool, $plugin);
      }
      catch (\Exception $e) {
        $this->logger->error(
          'Failed to register tool "@id": @message',
          ['@id' => $plugin_id, '@message' => $e->getMessage()]
        );
      }
    }
  }

  /**
   * Normalizes a tool input schema for the SDK Tool constructor.
   *
   * The SDK only converts an empty `properties` array to a JSON object inside
   * Tool::fromArray(); the constructor used here skips that step. Without this,
   * a schema with no properties serializes `properties` as `[]`, which MCP
   * rejects because it must be an object (`{}`). Normalizing here covers all
   * tool sources in one place.
   *
   * @param array<string, mixed> $schema
   *   The input schema as authored by the tool.
   *
   * @return array<string, mixed>
   *   A schema with `type` set to "object" and `properties` guaranteed to
   *   serialize as a JSON object.
   */
  private function normalizeObjectSchema(array $schema): array {
    $schema['type'] = 'object';
    $properties = $schema['properties'] ?? NULL;
    if ($properties === NULL || $properties === []) {
      $schema['properties'] = new \stdClass();
    }
    return $schema;
  }

  /**
   * Registers prompts from McpPromptConfig entities.
   *
   * Each prompt is registered through the SDK builder's explicit element API,
   * pairing a fully-built Prompt definition with a PromptConfigHandler and the
   * completion providers for its arguments.
   */
  private function registerPrompts(Builder $builder): void {
    foreach ($this->loadEnabledPromptConfigs() as $config) {
      try {
        $this->registerPrompt($builder, $config);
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
   *   The enabled prompt config entities.
   */
  private function loadEnabledPromptConfigs(): array {
    try {
      $entities = $this->entityTypeManager
        ->getStorage('mcp_prompt_config')
        ->loadByProperties(['status' => TRUE]);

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
   * Registers a single prompt config entity with the builder.
   */
  private function registerPrompt(Builder $builder, McpPromptConfig $config): void {
    $raw_arguments = $config->getArguments();

    $arguments = array_map(
      static fn(array $arg) => new PromptArgument(
        name: $arg['machine_name'],
        description: $arg['description'],
        required: $arg['required'],
      ),
      $raw_arguments,
    );

    $title = $config->getTitle();
    $prompt = new Prompt(
      name: (string) $config->id(),
      description: $config->getDescription(),
      arguments: $arguments,
      icons: NULL,
      meta: $title ? ['title' => $title] : NULL,
    );

    $completion_providers = $this->buildCompletionProviders($raw_arguments);
    $builder->add(
      $prompt,
      new PromptConfigHandler($config->getMessages(), $completion_providers),
      $completion_providers,
    );
  }

  /**
   * Builds completion providers keyed by argument machine name.
   *
   * @param array $arguments
   *   The raw argument definitions from config.
   *
   * @return array<string, \Mcp\Capability\Completion\ProviderInterface>
   *   Completion providers keyed by argument machine name.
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

  /**
   * Registers enabled resource template plugins.
   */
  private function registerResources(Builder $builder): void {
    try {
      $config = $this->configFactory
        ->get('mcp_server.resource_template_providers');
      $plugins = $config->get('plugins') ?? [];

      $enabled_plugins = array_filter(
        $plugins,
        static fn(array $cfg) => !empty($cfg['enabled']),
      );

      foreach ($enabled_plugins as $plugin_config) {
        $this->registerPluginResources(
          $builder,
          $plugin_config['id'],
          $plugin_config['configuration'] ?? [],
        );
      }
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to register MCP resource templates: @message',
        ['@message' => $e->getMessage()]
      );
    }
  }

  /**
   * Registers resources from a single resource template plugin.
   */
  private function registerPluginResources(
    Builder $builder,
    string $plugin_id,
    array $configuration,
  ): void {
    try {
      $plugin = $this->resourceTemplateProviderManager->createInstance(
        $plugin_id,
        $configuration,
      );

      $handler = new ResourceTemplateProviderHandler(
        $plugin,
        $this->resourceContentCache,
        $this->currentUser,
      );
      // The completion map is derived per plugin and shared by every template
      // the plugin exposes, since URI variables are declared once per plugin.
      $completion_providers = $this->buildResourceCompletionProviders(
        $plugin->getCompletionProviders(),
      );
      foreach ($plugin->getResources() as $resource_data) {
        $template = new ResourceTemplate(
          uriTemplate: $resource_data['uri'],
          name: $resource_data['name'],
          description: $resource_data['description'] ?? '',
          mimeType: $resource_data['mimeType'] ?? 'application/json',
        );
        $builder->add($template, $handler, $completion_providers);
      }
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to load resource plugin @plugin_id: @message',
        [
          '@plugin_id' => $plugin_id,
          '@message' => $e->getMessage(),
        ]
      );
    }
  }

  /**
   * Builds completion providers keyed by URI-template variable name.
   *
   * @param array<string, array<int, array{plugin_id: string, configuration?: array<string, mixed>}>> $declarations
   *   Provider declarations keyed by URI-template variable name.
   *
   * @return array<string, \Mcp\Capability\Completion\ProviderInterface>
   *   Completion providers keyed by URI-template variable name. Variables whose
   *   declarations all fail to instantiate are omitted entirely.
   */
  private function buildResourceCompletionProviders(array $declarations): array {
    return array_reduce(
      array_keys($declarations),
      function (array $carry, string $variable) use ($declarations): array {
        $providers = array_values(array_filter(array_map(
          fn(array $declaration) => $this
            ->createResourceProviderAdapter($declaration, $variable),
          $declarations[$variable],
        )));

        if ($providers === []) {
          return $carry;
        }

        $carry[$variable] = count($providers) === 1
          ? reset($providers)
          : new ChainedCompletionProvider($providers);

        return $carry;
      },
      [],
    );
  }

  /**
   * Creates a single resource completion adapter, returning NULL on failure.
   *
   * @param array{plugin_id?: string, configuration?: array<string, mixed>} $declaration
   *   A single provider declaration.
   * @param string $variable
   *   The URI-template variable the declaration belongs to.
   *
   * @return \Drupal\mcp_server\Capability\Loader\PluginProviderAdapter|null
   *   The adapter, or NULL when the declaration cannot be instantiated.
   */
  private function createResourceProviderAdapter(
    array $declaration,
    string $variable,
  ): ?PluginProviderAdapter {
    $plugin_id = $declaration['plugin_id'] ?? '';
    $configuration = $declaration['configuration'] ?? [];

    try {
      $plugin = $this->resourceCompletionProviderManager->createInstance(
        $plugin_id,
        $configuration,
      );

      return new PluginProviderAdapter($plugin, $configuration);
    }
    catch (\Throwable $e) {
      $this->logger->warning(
        'Failed to instantiate resource completion provider "@plugin_id" for URI variable "@variable": @message',
        [
          '@plugin_id' => $plugin_id,
          '@variable' => $variable,
          '@message' => $e->getMessage(),
        ]
      );
      return NULL;
    }
  }

  /**
   * Registers enabled resource provider plugins.
   */
  private function registerResourceProviders(Builder $builder): void {
    try {
      $config = $this->configFactory
        ->get('mcp_server.resource_providers');
      $plugins = $config->get('plugins') ?? [];

      $enabled_plugins = array_filter(
        $plugins,
        static fn(array $cfg) => !empty($cfg['enabled']),
      );

      foreach ($enabled_plugins as $plugin_config) {
        $this->registerProviderResources(
          $builder,
          $plugin_config['id'],
          $plugin_config['configuration'] ?? [],
        );
      }
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to register MCP resource providers: @message',
        ['@message' => $e->getMessage()]
      );
    }
  }

  /**
   * Registers concrete resources from a single provider plugin.
   */
  private function registerProviderResources(
    Builder $builder,
    string $plugin_id,
    array $configuration,
  ): void {
    try {
      $plugin = $this->resourceProviderManager->createInstance(
        $plugin_id,
        $configuration,
      );
      $handler = new ResourceProviderHandler(
        $plugin,
        $this->resourceContentCache,
        $this->currentUser,
      );
      foreach ($plugin->getResources() as $resource_data) {
        $resource = new ResourceDefinition(
          uri: $resource_data['uri'],
          name: $resource_data['name'],
          description: $resource_data['description'] ?? '',
          mimeType: $resource_data['mimeType'] ?? 'application/json',
          size: $resource_data['size'] ?? NULL,
        );
        $builder->add($resource, $handler);
      }
    }
    catch (\Exception $e) {
      $this->logger->error(
        'Failed to load resource provider @plugin_id: @message',
        [
          '@plugin_id' => $plugin_id,
          '@message' => $e->getMessage(),
        ]
      );
    }
  }

  /**
   * Normalizes the pagination limit to a sane value.
   */
  private function normalizePaginationLimit(mixed $value): int {
    $limit = (int) ($value ?: 50);

    if ($limit < 1 || $limit > 1000) {
      $this->logger->warning(
        'Invalid pagination_limit (@limit). Using default: 50',
        ['@limit' => $limit]
      );
      return 50;
    }

    return $limit;
  }

  /**
   * Builds the server instructions for the initialize handshake.
   *
   * Reads the optional "server_instructions" setting and lets modules refine
   * it via hook_mcp_server_instructions_alter(). A NULL or empty result omits
   * the field, matching the default behavior when nothing is configured.
   *
   * @param \Drupal\Core\Config\ImmutableConfig $config
   *   The mcp_server.settings configuration.
   *
   * @return string|null
   *   The instructions string, or NULL when none is configured.
   */
  private function buildInstructions(ImmutableConfig $config): ?string {
    $instructions = $config->get('server_instructions');
    $this->moduleHandler->alter('mcp_server_instructions', $instructions);

    return (is_string($instructions) && trim($instructions) !== '') ? $instructions : NULL;
  }

}
