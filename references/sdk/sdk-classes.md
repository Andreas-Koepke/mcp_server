# SDK Classes Reference

All `mcp/sdk ^0.4.0` classes and interfaces used by this module.

| SDK Class/Interface | Used By | Purpose |
|---------------------|---------|---------|
| `Mcp\Server` | McpServerFactory | Core server instance |
| `Mcp\Server\Builder` | McpServerFactory | Fluent server construction |
| `Mcp\Server\Handler\RuntimeToolHandlerInterface` | ToolPluginInterface | Contract every tool plugin satisfies for SDK dispatch |
| `Mcp\Server\Session\SessionStoreInterface` | SharedTempStoreSessionStore | Session persistence |
| `Mcp\Server\Session\SessionInterface` | RequestEvent subscribers | Session passed alongside requests |
| `Mcp\Server\ClientGateway` | ToolPluginInterface, McpToolSamplingTrait, ClientGatewayAwareInterface | Client sampling / progress / notify |
| `Mcp\Capability\Registry\Loader\LoaderInterface` | PromptConfigLoader | Register prompts |
| `Mcp\Capability\RegistryInterface` | PromptConfigLoader | Prompt registry target |
| `Mcp\Capability\Completion\ProviderInterface` | ChainedCompletionProvider, PluginProviderAdapter | Argument completion |
| `Mcp\Event\RequestEvent` | mcp_server_oauth McpAuthorizeOAuthSubscriber | Per-call authorization extension point |
| `Mcp\Schema\Request\CallToolRequest` | RequestEvent subscribers | `tools/call` DTO |
| `Mcp\Schema\Content\Content` | McpToolSamplingTrait | Sampling message content base |
| `Mcp\Schema\Result\CreateSamplingMessageResult` | McpToolSamplingTrait | Sampling return type |
| `Mcp\Schema\Prompt` / `PromptArgument` | PromptConfigLoader | Prompt + argument DTOs |
| `Mcp\Server\Transport\StreamableHttpTransport` | McpServerController | HTTP transport |
| `Mcp\Server\Transport\StdioTransport` | McpServerCommands | STDIO transport (Drush) |
