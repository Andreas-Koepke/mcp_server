# SDK Classes Reference

All `mcp/sdk ^0.1.0` classes and interfaces used by this module.

| SDK Class/Interface | Used By | Purpose |
|---------------------|---------|---------|
| `Mcp\Server` | McpServerFactory | Core server instance |
| `Mcp\Server\Handler\Request\RequestHandlerInterface` | CustomCallToolHandler | Intercept tool calls |
| `Mcp\Server\Session\SessionStoreInterface` | DatabaseSessionStore | Session persistence |
| `Mcp\Server\ClientGateway` | McpToolSamplingTrait | Client sampling requests |
| `Mcp\Capability\Registry\Loader\LoaderInterface` | PromptConfigLoader | Register prompts |
| `Mcp\Schema\JsonRpc\Error` | CustomCallToolHandler | JSON-RPC error responses |
| `StreamableHttpTransport` | McpServerController | HTTP transport |
