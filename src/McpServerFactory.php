<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\mcp_server\Cache\DrupalDiscoveryCache;
use Drupal\mcp_server\Capability\Loader\PromptConfigLoader;
use Drupal\mcp_server\Plugin\PromptArgumentCompletionProviderManager;
use Drupal\mcp_server\Plugin\ResourceProviderManager;
use Drupal\mcp_server\Plugin\ResourceTemplateProviderManager;
use Drupal\mcp_server\Plugin\ToolPluginInterface;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server\Resource\ResourceContentCache;
use Mcp\Capability\Discovery\CachedDiscoverer;
use Mcp\Capability\Discovery\Discoverer;
use Mcp\Capability\Registry\Loader\DiscoveryLoader;
use Mcp\Capability\Tool\NameValidator;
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
 * Tool plugins implement RuntimeToolHandlerInterface and are registered
 * with the SDK builder as the handler for their tool, so the SDK's
 * ReferenceHandler dispatches CallToolRequest directly to the plugin.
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
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AccountProxyInterface $currentUser,
    private readonly ContainerInterface $container,
    private readonly ResourceContentCache $resourceContentCache,
    private readonly CacheBackendInterface $discoveryCache,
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

    $builder = Server::builder()
      ->setServerInfo($server_name, $server_version)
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
   * Each tool plugin acts as its own RuntimeToolHandlerInterface, so the SDK's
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

        $builder->addTool(
          handler: $plugin,
          name: $name,
          title: (string) $definition->label,
          description: (string) $definition->description,
          inputSchema: $definition->inputSchema,
          outputSchema: $definition->outputSchema,
          annotations: $annotations,
        );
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
   * Registers prompts via the custom config loader.
   */
  private function registerPrompts(Builder $builder): void {
    $prompt_loader = new PromptConfigLoader(
      $this->entityTypeManager,
      $this->logger,
      $this->completionProviderManager,
    );
    $builder->addLoader($prompt_loader);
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

      foreach ($plugin->getResources() as $resource_data) {
        $builder->addResourceTemplate(
          handler: fn(string $uri) => $this->resourceContentCache->generate(
            $uri,
            fn() => $plugin->checkAccess($uri, $this->currentUser),
            fn() => $plugin->getResourceContent($uri),
          ),
          uriTemplate: $resource_data['uri'],
          name: $resource_data['name'],
          description: $resource_data['description'] ?? '',
          mimeType: $resource_data['mimeType'] ?? 'application/json',
        );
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
      foreach ($plugin->getResources() as $resource_data) {
        $uri = $resource_data['uri'];
        $builder->addResource(
          handler: fn() => $this->resourceContentCache->generate(
            $uri,
            fn() => $plugin->checkAccess($uri, $this->currentUser),
            fn() => $plugin->getResourceContent($uri),
          ),
          uri: $uri,
          name: $resource_data['name'],
          description: $resource_data['description'] ?? '',
          mimeType: $resource_data['mimeType'] ?? 'application/json',
          size: $resource_data['size'] ?? NULL,
        );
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

}
