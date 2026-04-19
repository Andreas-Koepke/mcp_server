# SDK Classes Reference

All `mcp/sdk ^0.4.0` classes and interfaces used by this module.

| SDK Class/Interface | Used By | Purpose |
|---------------------|---------|---------|
| `Mcp\Server` | McpServerFactory | Core server instance |
| `Mcp\Server\Builder` | McpServerFactory | Fluent server construction |
| `Mcp\Server\Handler\Request\RequestHandlerInterface` | CustomCallToolHandler | Intercept tool calls |
| `Mcp\Server\Session\SessionStoreInterface` | DatabaseSessionStore | Session persistence |
| `Mcp\Server\Session\SessionInterface` | CustomCallToolHandler | Session passed into handlers |
| `Mcp\Server\ClientGateway` | CustomCallToolHandler, McpToolSamplingTrait, ClientGatewayAwareInterface | Client sampling / progress / notify |
| `Mcp\Capability\Registry\Loader\LoaderInterface` | PromptConfigLoader | Register prompts |
| `Mcp\Capability\RegistryInterface` | PromptConfigLoader | Prompt registry target |
| `Mcp\Capability\Completion\ProviderInterface` | ChainedCompletionProvider, PluginProviderAdapter | Argument completion |
| `Mcp\Schema\JsonRpc\Error` / `Request` / `Response` | CustomCallToolHandler | JSON-RPC envelopes |
| `Mcp\Schema\Request\CallToolRequest` | CustomCallToolHandler | `tools/call` DTO |
| `Mcp\Schema\Result\CallToolResult` | CustomCallToolHandler | `tools/call` result DTO |
| `Mcp\Schema\Content\TextContent` | CustomCallToolHandler | Text-type tool result content |
| `Mcp\Schema\Content\Content` | McpToolSamplingTrait | Sampling message content base |
| `Mcp\Schema\Result\CreateSamplingMessageResult` | McpToolSamplingTrait | Sampling return type |
| `Mcp\Schema\Prompt` / `PromptArgument` | PromptConfigLoader | Prompt + argument DTOs |
| `Mcp\Server\Transport\StreamableHttpTransport` | McpServerController | HTTP transport |
| `Mcp\Server\Transport\StdioTransport` | McpServerCommands | STDIO transport (Drush) |
