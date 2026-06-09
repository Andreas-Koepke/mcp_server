# SDK Classes Reference

All `mcp/sdk dev-main` (unreleased 0.6.x) classes and interfaces used by this module.

| SDK Class/Interface | Used By | Purpose |
|---------------------|---------|---------|
| `Mcp\Server` | McpServerFactory | Core server instance |
| `Mcp\Server\Builder` | McpServerFactory | Fluent server construction; `add()` pairs a definition with a handler |
| `Mcp\Server\Handler\ToolHandlerInterface` | ToolPluginInterface | Contract every tool plugin satisfies for SDK dispatch |
| `Mcp\Server\Handler\ResourceHandlerInterface` | ResourceProviderHandler | Explicit resource handler contract |
| `Mcp\Server\Handler\ResourceTemplateHandlerInterface` | ResourceTemplateProviderHandler | Explicit resource template handler contract |
| `Mcp\Server\Handler\PromptHandlerInterface` | PromptConfigHandler | Explicit prompt handler contract |
| `Mcp\Server\Session\SessionStoreInterface` | SharedTempStoreSessionStore | Session persistence |
| `Mcp\Server\Session\SessionInterface` | RequestEvent subscribers | Session passed alongside requests |
| `Mcp\Server\ClientGateway` | ToolPluginInterface, McpToolSamplingTrait, ClientGatewayAwareInterface | Client sampling / progress / notify |
| `Mcp\Capability\Completion\ProviderInterface` | ChainedCompletionProvider, PluginProviderAdapter | Argument completion |
| `Mcp\Event\RequestEvent` | Authorization subscribers (custom modules; OAuth2 companion project) | Per-call authorization extension point |
| `Mcp\Schema\Request\CallToolRequest` | RequestEvent subscribers | `tools/call` DTO |
| `Mcp\Schema\Content\Content` | McpToolSamplingTrait | Sampling message content base |
| `Mcp\Schema\Result\CreateSamplingMessageResult` | McpToolSamplingTrait | Sampling return type |
| `Mcp\Schema\Prompt` / `PromptArgument` | McpServerFactory | Prompt + argument DTOs |
| `Mcp\Server\Transport\StreamableHttpTransport` | McpServerController | HTTP transport |
| `Mcp\Server\Transport\Http\Middleware\ProtocolVersionMiddleware` | McpServerController | MCP protocol-version header validation |
| `Mcp\Server\Transport\StdioTransport` | McpServerCommands | STDIO transport (Drush) |
