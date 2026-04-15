# Prompt Registration

How prompts defined in Drupal config entities become available in the MCP SDK.

`PromptConfigLoader` (`src/Capability/Loader/PromptConfigLoader.php`) implements
`Mcp\Capability\Registry\Loader\LoaderInterface`. It is called during server build.

`load()` queries `EntityTypeManagerInterface` for enabled `McpPromptConfig` entities
directly, then registers each with the SDK's prompt registry. It also wires completion
providers for prompt arguments via `PromptArgumentCompletionProviderManager`.
