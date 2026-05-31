# Prompt Registration

How prompts defined in Drupal config entities become available in the MCP SDK.

`McpServerFactory::registerPrompts()` (`src/McpServerFactory.php`) queries
`EntityTypeManagerInterface` for enabled `McpPromptConfig` entities and registers
each through the SDK builder's explicit element API:
`Builder::add($prompt, $handler, $completionProviders)`.

Each prompt is paired with a `PromptConfigHandler`
(`src/Capability/Handler/PromptConfigHandler.php`, implementing
`Mcp\Server\Handler\PromptHandlerInterface`) that returns the configured message
templates. Completion providers for prompt arguments are built via
`PromptArgumentCompletionProviderManager` and passed as the third `Builder::add()`
argument, keyed by argument machine name.
