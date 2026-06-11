---
id: 3
group: "core-wiring"
dependencies: [1, 2]
status: "completed"
created: "2026-04-19"
skills:
  - drupal-backend
  - php
---

# Wire Resource Providers into McpServerFactory

## Objective

Extend `McpServerFactory` to read `mcp_server.resource_providers` config, instantiate enabled provider plugins, and register each enumerated concrete resource via `Builder::addResource()`. Enforce per-URI access using the plugin's `checkAccess()` before returning content.

## Skills Required

- `drupal-backend` — Drupal service injection, config factory usage.
- `php` — Closure capture semantics, `mcp/sdk ^0.4.0` Builder API.

## Acceptance Criteria

- [ ] `McpServerFactory` constructor accepts a new `ResourceProviderManager $resourceProviderManager` parameter (readonly).
- [ ] `mcp_server.services.yml` passes the new service argument to `mcp_server.server.factory` in the correct positional order.
- [ ] A new private method `registerResourceProviders(Builder $builder)` mirrors the shape of `registerResources()` but reads the `mcp_server.resource_providers` config and calls `$builder->addResource()` once per entry returned by `getResources()` on each enabled plugin.
- [ ] The handler closure invokes `$plugin->checkAccess($uri, $currentUser)` before `getResourceContent($uri)`. If access is denied the handler throws `McpAuthorizationDeniedException` (reuse the existing exception) so the SDK surfaces a proper JSON-RPC error.
- [ ] If `getResourceContent()` returns `NULL`, the handler throws an SDK-appropriate exception (use `\RuntimeException` with a message "Resource not found: {uri}" — same pattern already used elsewhere in the module for similar cases).
- [ ] `create()` calls `$this->registerResourceProviders($builder)` immediately after `$this->registerResources($builder)`.
- [ ] Errors during registration are logged via `$this->logger->error()` but do not fatal — mirroring the existing `registerResources()` try/catch pattern.
- [ ] `phpstan` passes on `McpServerFactory`.

## Technical Requirements

- The SDK entry point is `Mcp\Server\Builder::addResource(handler, uri, name, description, mimeType, size)` per `mcp/sdk ^0.4.0` (confirm exact parameter names from the installed package; the existing `addResourceTemplate()` call is the reference template).
- Handler closures must capture the already-instantiated `$plugin` and the URI string. Instantiate each plugin exactly once per request and reuse it across all of its enumerated URIs.
- Reuse existing services: `ConfigFactoryInterface`, `LoggerInterface`, `AccountProxyInterface currentUser`.
- Do not consolidate with `registerResources()` — keep the two methods side by side for diff locality and clarity.

## Input Dependencies

- Task 01: `ResourceProviderInterface` and `ResourceProviderManager` service.
- Task 02: `mcp_server.resource_providers` schema (so reading the config does not warn under strict schema).

## Output Artifacts

- Updated `src/McpServerFactory.php` (new constructor param, new private method, new call in `create()`).
- Updated `mcp_server.services.yml` (new argument on `mcp_server.server.factory`).

## Implementation Notes

<details>

**Constructor signature change** — append `private readonly ResourceProviderManager $resourceProviderManager` at the end of the promoted-constructor parameter list (after `$requestStack`). Add matching `use Drupal\mcp_server\Plugin\ResourceProviderManager;` import.

**Services** — update `mcp_server.server.factory` arguments in `mcp_server.services.yml`, appending `'@plugin.manager.mcp_server.resource_provider'` as the last argument (positional order must match constructor). Update the PHPDoc above the constructor to include the new parameter.

**New method** — model after `registerResources()` / `registerPluginResources()`:

```php
private function registerResourceProviders(Builder $builder): void {
  try {
    $config = $this->configFactory->get('mcp_server.resource_providers');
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

private function registerProviderResources(
  Builder $builder,
  string $plugin_id,
  array $configuration,
): void {
  try {
    $plugin = $this->resourceProviderManager->createInstance($plugin_id, $configuration);
    $current_user = $this->currentUser;

    foreach ($plugin->getResources() as $resource_data) {
      $uri = $resource_data['uri'];
      $builder->addResource(
        handler: function () use ($plugin, $uri, $current_user) {
          $access = $plugin->checkAccess($uri, $current_user);
          if (!$access->isAllowed()) {
            throw new McpAuthorizationDeniedException(
              sprintf('Access denied for resource "%s"', $uri)
            );
          }
          $content = $plugin->getResourceContent($uri);
          if ($content === NULL) {
            throw new \RuntimeException(sprintf('Resource not found: %s', $uri));
          }
          return $content;
        },
        uri: $uri,
        name: $resource_data['name'],
        description: $resource_data['description'] ?? '',
        mimeType: $resource_data['mimeType'] ?? 'application/json',
      );
    }
  }
  catch (\Exception $e) {
    $this->logger->error(
      'Failed to load resource provider plugin @plugin_id: @message',
      ['@plugin_id' => $plugin_id, '@message' => $e->getMessage()]
    );
  }
}
```

Before coding the closure above, **open `vendor/mcp/sdk/src/Server/Builder.php` and confirm the exact signature of `addResource()`** (named arguments used here must match the SDK method's parameter names). If the SDK uses different names (e.g. positional only), adapt accordingly.

Add to `create()` right after `$this->registerResources($builder);`:
```php
$this->registerResourceProviders($builder);
```

Add `use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;` to the imports.

**Verification:**
```bash
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/McpServerFactory.php
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/src/McpServerFactory.php web/modules/contrib/mcp_server/mcp_server.services.yml
```

</details>
