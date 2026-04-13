# MCP SDK Integration

How this module integrates with `mcp/sdk ^0.1.0`.

- [server-lifecycle.md](server-lifecycle.md) — Server build, configuration, HTTP and STDIO request handling
- [tool-dispatch.md](tool-dispatch.md) — How `tools/call` requests bypass SDK dispatch and reach Drupal plugins
- [prompt-registration.md](prompt-registration.md) — How config entity prompts are loaded into the SDK registry
- [session-persistence.md](session-persistence.md) — Database-backed session storage, two-table design, TTL
- [client-sampling.md](client-sampling.md) — How tools request AI client text generation via `ClientGateway`
- [sdk-classes.md](sdk-classes.md) — Reference table of all SDK classes/interfaces used
