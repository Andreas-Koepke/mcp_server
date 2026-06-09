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

## Example providers

Core ships no completion providers. The examples companion project
provides ready-made ones, such as a static-list provider (values from a
hardcoded list in configuration) and an entity-query provider (queries
Drupal entities by type and optional bundle). A custom module supplies its
own by adding a `#[PromptArgumentCompletionProvider]` plugin.

## How they're wired

Each prompt argument in `McpPromptConfig` can reference completion providers via
`completion_providers` array (each entry: `{plugin_id, configuration}`). During prompt
registration, `McpServerFactory::registerPrompts()` wires these into the SDK's
completion system by passing them (keyed by argument machine name) as the third
`Builder::add()` argument.
