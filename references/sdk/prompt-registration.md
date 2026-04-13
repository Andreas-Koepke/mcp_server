# Prompt Registration

How prompts defined in Drupal config entities become available in the MCP SDK.

`PromptConfigLoader` (`src/Capability/Loader/PromptConfigLoader.php`) implements
`Mcp\Capability\Registry\Loader\LoaderInterface`. It is called during server build.

`load()` calls `McpBridgeService::getEnabledPrompts()` to get all prompt definitions from
enabled `McpPromptConfig` entities, then registers each with the SDK's prompt registry.
It also wires completion providers for prompt arguments via
`PromptArgumentCompletionProviderManager`.
