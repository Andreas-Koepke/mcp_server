<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Site\Settings;
use Drupal\mcp_server\Cache\DrupalDiscoveryCache;
use Drupal\mcp_server\Capability\Handler\PromptConfigHandler;
use Drupal\mcp_server\Capability\Handler\ResourceProviderHandler;
use Drupal\mcp_server\Capability\Handler\ResourceTemplateProviderHandler;
use Drupal\mcp_server\Capability\Handler\ShieldedReferenceHandler;
use Drupal\mcp_server\Capability\Loader\ChainedCompletionProvider;
use Drupal\mcp_server\Capability\Loader\PluginProviderAdapter;
use Drupal\mcp_server\Capability\Loader\ShieldedCompletionProvider;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Entity\McpPromptConfig;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Plugin\ArgumentCompletionProviderManager;
use Drupal\mcp_server\Plugin\ResourceProviderManager;
use Drupal\mcp_server\Plugin\ResourceTemplateProviderManager;
use Drupal\mcp_server\Plugin\ToolPluginInterface;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server\Resource\ResourceContentCache;
use Drupal\mcp_server\Session\SessionStoreFactoryInterface;
use Mcp\Capability\Discovery\CachedDiscoverer;
use Mcp\Capability\Discovery\Discoverer;
use Mcp\Capability\Registry\Loader\DiscoveryLoader;
use Mcp\Capability\Registry\ReferenceHandler;
use Mcp\Capability\Tool\NameValidator;
use Mcp\Schema\Prompt;
use Mcp\Schema\PromptArgument;
use Mcp\Schema\ResourceDefinition;
use Mcp\Schema\ResourceTemplate;
use Mcp\Schema\Tool;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server;
use Mcp\Server\Builder;
use Mcp\Server\Session\SessionLockInterface;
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
   * JSON Schema keywords whose value is a single sub-schema.
   */
  private const SUB_SCHEMA_KEYWORDS = [
    'additionalItems',
    'additionalProperties',
    'contains',
    'contentSchema',
    'else',
    'if',
    'not',
    'propertyNames',
    'then',
    'unevaluatedItems',
    'unevaluatedProperties',
  ];

  /**
   * JSON Schema keywords whose value maps names to sub-schemas.
   */
  private const SUB_SCHEMA_MAP_KEYWORDS = [
    '$defs',
    'definitions',
    'dependentSchemas',
    'patternProperties',
    'properties',
  ];

  /**
   * JSON Schema keywords whose value is a list of sub-schemas.
   */
  private const SUB_SCHEMA_LIST_KEYWORDS = [
    'allOf',
    'anyOf',
    'oneOf',
    'prefixItems',
  ];

  /**
   * Constructs an McpServerFactory.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Psr\EventDispatcher\EventDispatcherInterface $eventDispatcher
   *   The event dispatcher (PSR-14, for the SDK builder).
   * @param \Drupal\mcp_server\Session\SessionStoreFactoryInterface $sessionStoreFactory
   *   Builds the per-server session store.
   * @param \Mcp\Server\Session\SessionLockInterface $sessionLock
   *   The session lock.
   * @param \Drupal\mcp_server\Plugin\ToolPluginManager $toolPluginManager
   *   The tool plugin manager.
   * @param \Drupal\mcp_server\Plugin\ResourceProviderManager $resourceProviderManager
   *   The resource provider plugin manager.
   * @param \Drupal\mcp_server\Plugin\ResourceTemplateProviderManager $resourceTemplateProviderManager
   *   The resource template provider plugin manager.
   * @param \Drupal\mcp_server\Plugin\ArgumentCompletionProviderManager $completionProviderManager
   *   The argument completion provider plugin manager.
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
   * @param \Drupal\Core\PrivateKey $privateKey
   *   The private key, for signing the multi round-trip request state.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerInterface $logger,
    private readonly EventDispatcherInterface $eventDispatcher,
    private readonly SessionStoreFactoryInterface $sessionStoreFactory,
    private readonly SessionLockInterface $sessionLock,
    private readonly ToolPluginManager $toolPluginManager,
    private readonly ResourceProviderManager $resourceProviderManager,
    private readonly ResourceTemplateProviderManager $resourceTemplateProviderManager,
    private readonly ArgumentCompletionProviderManager $completionProviderManager,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AccountProxyInterface $currentUser,
    private readonly ContainerInterface $container,
    private readonly ResourceContentCache $resourceContentCache,
    private readonly CacheBackendInterface $discoveryCache,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly PrivateKey $privateKey,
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
   * Discovery-registered tools are module-level extensions: they are loaded
   * on every server and bypass the server's tools allowlist, the plugin
   * isEnabled() and checkAccess() gates, and the exposedTools() inventory.
   * A tool that needs per-server curation or access control must be a tool
   * plugin instead.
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
   * Callers choose the server: the HTTP controller takes it from the route or
   * the resolver chain, the Drush command from its option or the chain.
   *
   * @param \Drupal\mcp_server\Entity\McpServer $server
   *   The server entity to build.
   *
   * @return \Mcp\Server
   *   The configured MCP server.
   */
  public function create(McpServer $server): Server {
    $builder = Server::builder()
      ->setServerInfo((string) $server->label(), $server->getServerVersion())
      ->setInstructions($this->buildInstructions($server))
      ->setPaginationLimit(
        $this->normalizePaginationLimit($server->getPaginationLimit())
      )
      ->setLogger($this->logger)
      ->setEventDispatcher($this->eventDispatcher)
      ->setSession($this->sessionStoreFactory->get($server))
      ->setSessionLock($this->sessionLock)
      ->setContainer($this->container)
      ->setReferenceHandler(
        new ShieldedReferenceHandler(new ReferenceHandler($this->container)),
      );

    $builder->setRequestState($this->requestStateKey());

    $this->registerTools($builder, $server);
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
   * Derives the key that signs the multi round-trip request state.
   *
   * On protocol 2026-07-28 a tool that elicits more than once carries earlier
   * answers to the next round in a requestState the client echoes back. The
   * retry can reach any web head, so the key comes from secrets they share.
   *
   * @return string
   *   The signing key.
   */
  private function requestStateKey(): string {
    return Crypt::hmacBase64('mcp_server.request_state', $this->privateKey->get() . Settings::getHashSalt());
  }

  /**
   * Lists the tool plugins a server exposes, keyed by MCP tool name.
   *
   * Without an account, this is the account-independent configured inventory
   * used by drush mcp:tools. When an account is supplied, access is checked
   * before duplicate names are discarded, so an inaccessible plugin cannot
   * shadow an accessible one. Tools registered through addDiscovery() are not
   * tool plugins and are not part of this inventory.
   *
   * @param \Drupal\mcp_server\Entity\McpServer $server
   *   The server whose tool set to resolve.
   * @param \Drupal\Core\Session\AccountInterface|null $account
   *   The account to filter by before duplicate-name resolution, or NULL for
   *   an account-independent inventory.
   *
   * @return array<string, \Drupal\mcp_server\Plugin\ToolPluginInterface>
   *   Instantiated tool plugins keyed by the name they register under.
   */
  public function exposedTools(McpServer $server, ?AccountInterface $account = NULL): array {
    $exposed = [];
    $name_validator = new NameValidator();
    $definitions = $this->toolPluginManager->getDefinitions();

    foreach (array_diff($server->getTools() ?? [], array_keys($definitions)) as $plugin_id) {
      $this->logger->warning(
        'MCP server "@server" lists unknown tool plugin "@id"; its providing module may be uninstalled.',
        ['@server' => $server->id(), '@id' => $plugin_id]
      );
    }

    foreach ($definitions as $plugin_id => $definition) {
      if (!$server->exposesTool($plugin_id)) {
        continue;
      }
      try {
        $plugin = $this->toolPluginManager->createInstance($plugin_id);
        if (!$plugin instanceof ToolPluginInterface || !$plugin->isEnabled()) {
          continue;
        }
      }
      catch (\Exception $e) {
        $this->logger->error(
          'Failed to initialize tool "@id": @message',
          ['@id' => $plugin_id, '@message' => $e->getMessage()]
        );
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
      if ($account !== NULL && !$plugin->checkAccess($account)->isAllowed()) {
        $this->logger->debug(
          'Tool "@id" hidden from user @uid by checkAccess().',
          ['@id' => $plugin->getPluginId(), '@uid' => $account->id()],
        );
        continue;
      }
      if (isset($exposed[$name])) {
        $this->logger->warning(
          'Duplicate MCP tool name "@name" from plugin "@new" ignored; already registered by "@existing".',
          [
            '@name' => $name,
            '@new' => $plugin_id,
            '@existing' => $exposed[$name]->getPluginId(),
          ]
        );
        continue;
      }
      $exposed[$name] = $plugin;
    }

    return $exposed;
  }

  /**
   * Registers the tool plugins the server exposes.
   *
   * Each tool plugin acts as its own ToolHandlerInterface, so the SDK's
   * ReferenceHandler dispatches CallToolRequest directly to the plugin.
   */
  private function registerTools(Builder $builder, McpServer $server): void {
    foreach ($this->exposedTools($server, $this->currentUser) as $name => $plugin) {
      $definition = $plugin->getPluginDefinition();
      if (!$definition instanceof ToolDefinition) {
        continue;
      }
      try {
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
          ['@id' => $plugin->getPluginId(), '@message' => $e->getMessage()]
        );
      }
    }
  }

  /**
   * Normalizes a tool input schema for the SDK Tool constructor.
   *
   * Authored as a PHP array, an empty object `{}` and an empty array `[]`
   * are the same value, and json_encode() emits `[]`. JSON Schema requires an
   * object wherever a schema is expected (`properties`, `items`,
   * `additionalProperties`, `$defs`, combinator members, ...), and strict MCP
   * clients reject `[]` there. The SDK only performs this conversion inside
   * Tool::fromArray(); the constructor used here does not, so the factory
   * walks the whole schema and replaces every empty sub-schema with a
   * \stdClass before the Tool is built. The walk mirrors the recursive
   * normalization the SDK moved into the Tool constructor in 0.8.
   *
   * @param array<string, mixed> $schema
   *   The input schema as authored by the tool.
   *
   * @return array<string, mixed>
   *   A schema with `type` set to "object" and every empty sub-schema,
   *   including the top-level `properties` map, guaranteed to serialize as a
   *   JSON object.
   */
  private function normalizeObjectSchema(array $schema): array {
    $schema['type'] = 'object';
    if (!isset($schema['properties'])) {
      $schema['properties'] = [];
    }
    return $this->normalizeSchema($schema);
  }

  /**
   * Recursively replaces empty sub-schemas with \stdClass.
   *
   * @param array<string, mixed> $schema
   *   A non-empty schema array.
   *
   * @return array<string, mixed>
   *   The schema with every nested empty sub-schema converted.
   */
  private function normalizeSchema(array $schema): array {
    foreach (self::SUB_SCHEMA_KEYWORDS as $keyword) {
      if (isset($schema[$keyword]) && is_array($schema[$keyword])) {
        $schema[$keyword] = $this->normalizeSubSchema($schema[$keyword]);
      }
    }

    foreach (self::SUB_SCHEMA_MAP_KEYWORDS as $keyword) {
      // Tool API writes an empty map as \ArrayObject so it encodes as `{}`,
      // but the SDK's Tool only accepts an array or \stdClass there.
      if (($schema[$keyword] ?? NULL) instanceof \ArrayObject) {
        $schema[$keyword] = $schema[$keyword]->getArrayCopy();
      }
      if (!isset($schema[$keyword]) || !is_array($schema[$keyword])) {
        continue;
      }
      if ($schema[$keyword] === []) {
        $schema[$keyword] = new \stdClass();
        continue;
      }
      foreach ($schema[$keyword] as $name => $sub_schema) {
        if (is_array($sub_schema)) {
          $schema[$keyword][$name] = $this->normalizeSubSchema($sub_schema);
        }
      }
    }

    foreach (self::SUB_SCHEMA_LIST_KEYWORDS as $keyword) {
      if (!isset($schema[$keyword]) || !is_array($schema[$keyword])) {
        continue;
      }
      // An empty list stays a list: `allOf: []` is already valid JSON.
      foreach ($schema[$keyword] as $index => $sub_schema) {
        if (is_array($sub_schema)) {
          $schema[$keyword][$index] = $this->normalizeSubSchema($sub_schema);
        }
      }
    }

    if (isset($schema['dependencies']) && is_array($schema['dependencies'])) {
      // Draft-07 `dependencies` maps a property name to either a list of
      // property names or a sub-schema. A populated list passes through; an
      // empty array is the empty schema `{}`.
      if ($schema['dependencies'] === []) {
        $schema['dependencies'] = new \stdClass();
      }
      foreach ($schema['dependencies'] as $name => $dependency) {
        if (is_array($dependency) && ($dependency === [] || !array_is_list($dependency))) {
          $schema['dependencies'][$name] = $this->normalizeSubSchema($dependency);
        }
      }
    }

    if (isset($schema['items']) && is_array($schema['items'])) {
      // `items` is a single sub-schema, or a list of them in draft-07 tuple
      // form. An empty array is the empty schema `{}`, not an empty tuple.
      if ($schema['items'] !== [] && array_is_list($schema['items'])) {
        foreach ($schema['items'] as $index => $item_schema) {
          if (is_array($item_schema)) {
            $schema['items'][$index] = $this->normalizeSubSchema($item_schema);
          }
        }
      }
      else {
        $schema['items'] = $this->normalizeSubSchema($schema['items']);
      }
    }

    return $schema;
  }

  /**
   * Normalizes one sub-schema, converting the empty schema to \stdClass.
   *
   * @param array<string, mixed> $schema
   *   The sub-schema.
   *
   * @return array<string, mixed>|\stdClass
   *   The normalized sub-schema, or \stdClass when it was empty.
   */
  private function normalizeSubSchema(array $schema): array|\stdClass {
    return $schema === [] ? new \stdClass() : $this->normalizeSchema($schema);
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

    $completion_declarations = array_reduce(
      $raw_arguments,
      static function (array $carry, array $argument): array {
        if (empty($argument['completion_providers'])) {
          return $carry;
        }

        $carry[$argument['machine_name']] =
          $argument['completion_providers'];
        return $carry;
      },
      [],
    );
    $completion_providers = $this->buildCompletionProviders(
      $completion_declarations,
    );
    $builder->add(
      $prompt,
      new PromptConfigHandler($config->getMessages(), $completion_providers),
      $completion_providers,
    );
  }

  /**
   * Builds completion providers shared by prompt and resource arguments.
   *
   * @param array<string, array<int, array{plugin_id: string, configuration?: array<string, mixed>}>> $declarations
   *   Provider declarations keyed by argument name.
   *
   * @return array<string, \Mcp\Capability\Completion\ProviderInterface>
   *   Completion providers keyed by argument name. Arguments whose
   *   declarations all fail to instantiate are omitted.
   */
  private function buildCompletionProviders(array $declarations): array {
    return array_reduce(
      array_keys($declarations),
      function (array $carry, string $argument_name) use ($declarations): array {
        $providers = array_values(array_filter(array_map(
          fn(array $declaration) => $this
            ->createProviderAdapter($declaration, $argument_name),
          $declarations[$argument_name],
        )));

        if ($providers === []) {
          return $carry;
        }

        $carry[$argument_name] = new ShieldedCompletionProvider(
          count($providers) === 1
            ? reset($providers)
            : new ChainedCompletionProvider($providers),
        );

        return $carry;
      },
      [],
    );
  }

  /**
   * Creates a single argument completion adapter.
   *
   * @param array{plugin_id?: string, configuration?: array<string, mixed>} $declaration
   *   A single provider declaration.
   * @param string $argument_name
   *   The prompt argument or resource URI variable name.
   *
   * @return \Drupal\mcp_server\Capability\Loader\PluginProviderAdapter|null
   *   The adapter, or NULL when the declaration cannot be instantiated.
   */
  private function createProviderAdapter(
    array $declaration,
    string $argument_name,
  ): ?PluginProviderAdapter {
    $plugin_id = $declaration['plugin_id'] ?? '';
    $configuration = $declaration['configuration'] ?? [];

    try {
      $plugin = $this->completionProviderManager->createInstance(
        $plugin_id,
        $configuration,
      );

      return new PluginProviderAdapter($plugin, $configuration);
    }
    catch (\Throwable $e) {
      $this->logger->warning(
        'Failed to instantiate completion provider "@plugin_id" for argument "@argument": @message',
        [
          '@plugin_id' => $plugin_id,
          '@argument' => $argument_name,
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
      foreach ($plugin->getResources() as $resource_data) {
        $completion_providers = $this->buildCompletionProviders(
          $plugin->getCompletionProviders($resource_data['uri']),
        );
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
   * Starts from the server entity's instructions and lets modules refine them
   * via hook_mcp_server_instructions_alter(). A NULL or empty result omits
   * the field, matching the default behavior when nothing is configured.
   *
   * @param \Drupal\mcp_server\Entity\McpServer $server
   *   The server being built.
   *
   * @return string|null
   *   The instructions string, or NULL when none is configured.
   */
  private function buildInstructions(McpServer $server): ?string {
    $instructions = $server->getServerInstructions();
    $this->moduleHandler->alter('mcp_server_instructions', $instructions, $server);

    return (is_string($instructions) && trim($instructions) !== '') ? $instructions : NULL;
  }

}
