# Completion Providers

How prompt arguments provide autocomplete suggestions.

Completion providers are plugins discovered via `#[PromptArgumentCompletionProvider]`
attributes. Manager: `PromptArgumentCompletionProviderManager`
(`src/Plugin/PromptArgumentCompletionProviderManager.php`).

## Interface

```php
interface PromptArgumentCompletionProviderInterface {
  getCompletions(string $current_value, array $configuration): array;
}
```

Also extends `ConfigurableInterface` and `PluginFormInterface`.

## Built-in providers

> **Note:** These providers are shipped by the `mcp_server_examples` submodule.
> Enable it with `drush en mcp_server_examples`.

**StaticListCompletionProvider** (`Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider\StaticListCompletionProvider`) — returns values from a hardcoded list in configuration.

**EntityQueryCompletionProvider** (`Drupal\mcp_server_examples\Plugin\PromptArgumentCompletionProvider\EntityQueryCompletionProvider`) — queries Drupal entities by type and optional bundle.

## How they're wired

Each prompt argument in `McpPromptConfig` can reference completion providers via
`completion_providers` array (each entry: `{plugin_id, configuration}`). During prompt
registration, `McpServerFactory::registerPrompts()` wires these into the SDK's
completion system by passing them (keyed by argument machine name) as the third
`Builder::add()` argument.
