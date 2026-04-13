# Completion Providers

How prompt arguments provide autocomplete suggestions.

Completion providers are plugins discovered via `#[PromptArgumentCompletionProvider]`
attributes. Manager: `PromptArgumentCompletionProviderManager`
(`src/Plugin/PromptArgumentCompletionProvider/`).

## Interface

```php
interface PromptArgumentCompletionProviderInterface {
  getCompletions(string $current_value, array $configuration): array;
}
```

Also extends `ConfigurableInterface` and `PluginFormInterface`.

## Built-in providers

**StaticListCompletionProvider** — returns values from a hardcoded list in configuration.

**EntityQueryCompletionProvider** — queries Drupal entities by type and optional bundle.

## How they're wired

Each prompt argument in `McpPromptConfig` can reference completion providers via
`completion_providers` array (each entry: `{plugin_id, configuration}`). During prompt
registration, `PromptConfigLoader` wires these into the SDK's completion system.
