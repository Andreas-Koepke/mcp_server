# mcp/sdk 0.1 -> 0.4 migration map

Installed version: `v0.4.0` (commit `1f5f7e16a3af23dd43ec0a5c972d7aa8e8429024`, released 2026-02-23).

Constraint bumped in:

- `web/modules/contrib/mcp_server/composer.json` (`mcp/sdk: ^0.4.0`)
- `/var/www/html/composer.json` (root project also pinned `^0.1.0` -> `^0.4.0`;
  required because the root constraint wins during resolution)

This memo is the authoritative lookup for tasks 002-004. For each `use Mcp\...`
imported by the 15 module files in scope, find the symbol FQCN below. Status
labels: `unchanged` | `renamed` | `moved` | `signature-changed` | `removed` |
`semantic-change`. "Call-site impact" is the practical effect on this module.

---

## Legend of relevant files (call-site index)

| # | File | Symbols imported from `Mcp\*` |
|---|------|------------------------------|
| F1 | `src/McpServerFactory.php` | `Mcp\Server`, `Mcp\Server\Builder`, `Mcp\Server\Session\SessionStoreInterface` |
| F2 | `src/Commands/McpServerCommands.php` | `Mcp\Server`, `Mcp\Server\Transport\StdioTransport` |
| F3 | `src/Controller/McpServerController.php` | `Mcp\Server`, `Mcp\Server\Transport\StreamableHttpTransport` |
| F4 | `src/Handler/CustomCallToolHandler.php` | `Mcp\Schema\Content\TextContent`, `Mcp\Server\ClientGateway`, `Mcp\Schema\JsonRpc\Error`, `Mcp\Schema\JsonRpc\Request`, `Mcp\Schema\JsonRpc\Response`, `Mcp\Schema\Request\CallToolRequest`, `Mcp\Schema\Result\CallToolResult`, `Mcp\Server\Handler\Request\RequestHandlerInterface`, `Mcp\Server\Session\SessionInterface` |
| F5 | `src/Plugin/ToolPluginInterface.php` | `Mcp\Server\ClientGateway` |
| F6 | `src/Traits/McpToolSamplingTrait.php` | `Mcp\Schema\Content\Content`, `Mcp\Schema\Result\CreateSamplingMessageResult`, `Mcp\Server\ClientGateway` |
| F7 | `src/ClientGatewayAwareInterface.php` | `Mcp\Server\ClientGateway` |
| F8 | `src/Capability/Loader/PromptConfigLoader.php` | `Mcp\Capability\Registry\Loader\LoaderInterface`, `Mcp\Capability\RegistryInterface`, `Mcp\Schema\Prompt`, `Mcp\Schema\PromptArgument` |
| F9 | `src/Capability/Loader/PluginProviderAdapter.php` | `Mcp\Capability\Completion\ProviderInterface` |
| F10 | `src/Capability/Loader/ChainedCompletionProvider.php` | `Mcp\Capability\Completion\ProviderInterface` |
| F11 | `src/Session/DatabaseSessionStore.php` | `Mcp\Server\Session\SessionStoreInterface` |
| F12 | `modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php` | `Mcp\Server\ClientGateway` |
| F13 | `modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php` | `Mcp\Server\ClientGateway` |
| F14 | `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php` | `Mcp\Server\ClientGateway` |
| F15 | `modules/mcp_server_tool_bridge/tests/src/Kernel/CustomCallToolHandlerTest.php` | `Mcp\Schema\Request\CallToolRequest`, `Mcp\Server\Session\SessionInterface` |

---

## Symbols (alphabetical by 0.1 FQCN)

### `Mcp\Capability\Completion\ProviderInterface`

- Status: **unchanged**
- 0.4 location: `Mcp\Capability\Completion\ProviderInterface`
- Signature: single method `getCompletions(string $currentValue): array`
  returning `string[]`. Identical to 0.1.
- Call-site impact (F9, F10): none. `PluginProviderAdapter` and
  `ChainedCompletionProvider` continue to work.

### `Mcp\Capability\Registry\Loader\LoaderInterface`

- Status: **unchanged**
- 0.4 location: `Mcp\Capability\Registry\Loader\LoaderInterface`
- Signature: single method `load(RegistryInterface $registry): void`. Identical
  contract.
- Call-site impact (F8): none. `PromptConfigLoader` implements it correctly.

### `Mcp\Capability\RegistryInterface`

- Status: **signature-changed** (new methods added since 0.1, but methods we
  actually call are unchanged)
- 0.4 location: `Mcp\Capability\RegistryInterface`
- Contract delta: `registerPrompt(Prompt $prompt, callable|array|string
  $handler, array $completionProviders = [], bool $isManual = false): void` is
  the shape we use and is identical in 0.4. New methods
  (`getDiscoveryState`, `setDiscoveryState`, pagination-aware `getTools`/
  `getResources`/`getResourceTemplates`/`getPrompts` via `Page`, `hasResources`,
  `hasResourceTemplates`, etc.) exist but do not affect `PromptConfigLoader`
  because we only *call* `registerPrompt`.
- Call-site impact (F8): none. The loader passes `TRUE` as the fourth
  `$isManual` flag.

### `Mcp\Schema\Content\Content`

- Status: **unchanged**
- 0.4 location: `Mcp\Schema\Content\Content`
- Abstract base, constructor `__construct(public readonly string $type)`.
  No functional change.
- Call-site impact (F6): none. `McpToolSamplingTrait` only uses the type as a
  type hint on `sample()`.

### `Mcp\Schema\Content\TextContent`

- Status: **unchanged** for our usage (wire format compatible)
- 0.4 location: `Mcp\Schema\Content\TextContent`
- Constructor: `__construct(mixed $text, ?Annotations $annotations = null)`.
  Identical positional signature to 0.1 for the single-arg form we use.
  Arrays/objects passed to `$text` are auto-JSON-encoded, strings are coerced.
- Wire format: `{"type": "text", "text": "...", "annotations": {...}?}`.
  Compatible.
- Call-site impact (F4): none. `new TextContent($string)` keeps working.

### `Mcp\Schema\JsonRpc\Error`

- Status: **unchanged**
- 0.4 location: `Mcp\Schema\JsonRpc\Error`
- Constructor: `__construct(string|int $id, int $code, string $message,
  mixed $data = null)`. Readonly promoted properties. Factory helpers
  (`forInvalidParams`, `forInternalError`, etc.) intact.
- Wire format: `{"jsonrpc": "2.0", "id": ..., "error": {"code": ..., "message":
  ..., "data"?: ...}}`. Identical to 0.1.
- Call-site impact (F4): none. `CustomCallToolHandler` returns `Response`,
  never `Error` directly, so the return-type union `Response|Error` is
  compatible with the new `RequestHandlerInterface` signature.

### `Mcp\Schema\JsonRpc\Notification`

- Status: **unchanged** (not directly imported by the in-scope files, but used
  transitively by `ClientGateway::notify()`)
- 0.4 location: `Mcp\Schema\JsonRpc\Notification` (abstract base). Concrete
  notification classes live under `Mcp\Schema\Notification\*`.

### `Mcp\Schema\JsonRpc\Request`

- Status: **unchanged**
- 0.4 location: `Mcp\Schema\JsonRpc\Request` (abstract base for all protocol
  requests, not the concrete `CallToolRequest` etc.).
- Exposes `getId(): string|int`, `withId()`, `withMeta()`, `getMeta()`, and
  `jsonSerialize()`. Subclasses implement `getMethod()` and `fromParams()`.
- Wire format: `{"jsonrpc":"2.0","id":...,"method":"...","params":{...}?}`.
  Unchanged.
- Call-site impact (F4): none. `supports()` and `handle()` still receive
  `Request` as the base type.

### `Mcp\Schema\JsonRpc\Response`

- Status: **unchanged**
- 0.4 location: `Mcp\Schema\JsonRpc\Response`
- Constructor: `__construct(string|int $id, mixed $result)`. Readonly promoted
  properties. Wire format `{"jsonrpc":"2.0","id":...,"result":...}`.
- Call-site impact (F4): none. `new Response($request->getId(), $result)` still
  works.

### `Mcp\Schema\Prompt`

- Status: **signature-changed** (additive only)
- 0.4 location: `Mcp\Schema\Prompt`
- Constructor in 0.4: `__construct(string $name, ?string $description = null,
  ?array $arguments = null, ?array $icons = null, ?array $meta = null)`.
  New `$icons` and `$meta` parameters were appended to the end.
- Call-site impact (F8): `PromptConfigLoader::registerPrompt()` already uses
  **named arguments** for every parameter and passes `icons: NULL, meta: ...`,
  so the additive params are a non-issue. **Downstream tasks: do not refactor
  the named-argument call pattern away.**
- Wire format: JSON-serialised output now includes `icons` and `_meta` keys
  when set. That is additive and backward-compatible on the wire.

### `Mcp\Schema\PromptArgument`

- Status: **unchanged**
- 0.4 location: `Mcp\Schema\PromptArgument`
- Constructor: `__construct(string $name, ?string $description = null,
  ?bool $required = null)`. Identical to 0.1.
- Call-site impact (F8): none.

### `Mcp\Schema\Request\CallToolRequest`

- Status: **signature-changed** (minor)
- 0.4 location: `Mcp\Schema\Request\CallToolRequest`
- Constructor: `__construct(public readonly string $name, public readonly
  array $arguments)`. In 0.4 `$arguments` is a non-nullable `array` (defaults
  to `[]` during deserialization). In 0.1 it may have been `?array` - confirm
  if needed, but the call-sites only **read** `$request->arguments`, never
  construct one directly.
- Method name: `tools/call` (unchanged).
- Call-site impact (F4, F15): the expression
  `$request->arguments ?? []` in `CustomCallToolHandler::handle()` is now
  redundant (property is always an array). **Task 002 should simplify to just
  `$request->arguments`.** Not strictly required for correctness.
- Wire format: `{"name": "...", "arguments": {...}}`. Unchanged.

### `Mcp\Schema\Result\CallToolResult`

- Status: **signature-changed** (additive)
- 0.4 location: `Mcp\Schema\Result\CallToolResult`
- Constructor in 0.4: `__construct(array $content, bool $isError = false,
  ?array $structuredContent = null, ?array $meta = null)`. `$structuredContent`
  and `$meta` are new optional parameters.
- Static helpers: `CallToolResult::success(array $content, ?array $meta = null)`
  and `CallToolResult::error(array $content, ?array $meta = null)` are present.
  **`::error()` in 0.4 takes `($content, $meta)` - no `$isError` bool needed.**
- Call-site impact (F4): `CallToolResult::error([new TextContent(...)])` in
  `CustomCallToolHandler` still works. `new CallToolResult($this->formatResult(
  $result))` (positional, one arg) also still works because new params have
  defaults.
- Wire format: `{"content": [...], "isError": bool, "structuredContent"?: {...},
  "_meta"?: {...}}`. `structuredContent` is new in 0.3+; ignoring it is
  backward-compatible. `isError` key is always emitted.

### `Mcp\Schema\Result\CreateSamplingMessageResult`

- Status: **unchanged** for our usage
- 0.4 location: `Mcp\Schema\Result\CreateSamplingMessageResult`
- We only use it as a return type from `ClientGateway::sample()`; no
  construction.
- Call-site impact (F6): none.

### `Mcp\Server`

- Status: **moved** (namespace collapsed to root)
- 0.1 location: `Mcp\Server` (namespace + class confusion possible)
- 0.4 location: **still `Mcp\Server`** (class in root `Mcp` namespace,
  declared in `src/Server.php`). The class is `final` with constructor
  `__construct(Protocol $protocol, LoggerInterface $logger = new NullLogger())`
  and two methods: `static builder(): Builder` and
  `run(TransportInterface $transport): mixed`.
- Call-site impact (F1, F2, F3): none for users who call
  `Server::builder()->...->build()` and then `$server->run($transport)`. That
  is exactly what `McpServerFactory`, `McpServerCommands`, and
  `McpServerController` do.

### `Mcp\Server\Builder`

- Status: **signature-changed** (additive + one breaking change from 0.2)
- 0.4 location: `Mcp\Server\Builder`
- Fluent methods we use (`setServerInfo`, `setPaginationLimit`, `setLogger`,
  `setEventDispatcher`, `setSession`, `addRequestHandler`, `addTool`,
  `addResourceTemplate`, `addLoaders`, `build`) are all present.
- Breaking change (**from 0.2**, already baked into 0.4): `addLoaders()`
  signature is now `addLoaders(iterable $loaders)` instead of the old
  `addLoaders(...$loaders)` variadic. `McpServerFactory::registerPrompts()`
  currently calls `$builder->addLoaders($prompt_loader)` passing a single
  object, which **is not iterable and will fail**. Must change to
  `$builder->addLoader($prompt_loader)` (singular) or wrap in an array.
  **Task 002 action item.**
- Other additions (`addPrompt`, `addResource`, `addNotificationHandler`,
  `setCapabilities`, `setResourceSubscriptionManager`, `setSchemaGenerator`,
  `setDiscoverer`, `setProtocolVersion`, `setDiscovery`) are new in 0.3/0.4
  and do not affect existing call-sites.
- `addTool()` gained `icons`, `meta`, and `outputSchema` parameters since 0.3.
  `McpServerFactory::registerTools()` uses named arguments for `handler`,
  `name`, `description`, `inputSchema`, so it is forward-compatible.

### `Mcp\Server\ClientGateway`

- Status: **semantic-change** (class still exists; surrounding ecosystem
  around injection changed in 0.2)
- 0.4 location: `Mcp\Server\ClientGateway`
- Class is `non-final` (documented with `@final` in docblock but not
  enforced), constructor `__construct(SessionInterface $session)` - same
  as 0.1.
- Methods: `notify(Notification)`, `log(LoggingLevel, mixed, ?string)`,
  `progress(float, ?float, ?string)`, `sample(...)`, `elicit(...)`,
  `supportsElicitation()`. Private `request()` method for low-level RPC.
- Critical 0.2 change: **`ClientGateway` can no longer be argument-injected
  into tool handlers.** The SDK's own dispatcher no longer walks tool
  parameter types and pushes a `ClientGateway` - it pushes a `RequestContext`.
  Consumers now have to call `RequestContext::getClientGateway()`.
- Call-site impact:
  - F4 (`CustomCallToolHandler`): we construct the gateway **manually** via
    `new ClientGateway($session)`. This still works because the class is
    public and the constructor is unchanged. Our custom handler bypasses the
    SDK dispatcher, so the "no argument injection" rule does not apply to us.
    **Load-bearing: this means `CustomCallToolHandler` is effectively
    immune to the 0.2 DI-surface break.** Task 002 only needs to re-verify
    the manual construction.
  - F5, F6, F7, F12, F13, F14: these hold the gateway as a type hint. No
    behavioural change; manual-injection pattern via
    `ClientGatewayAwareInterface::setClientGateway()` continues to work.
- Wire-format impact: none (client-side helper).

### `Mcp\Server\Handler\Request\RequestHandlerInterface`

- Status: **unchanged** contract (fully compatible)
- 0.4 location: `Mcp\Server\Handler\Request\RequestHandlerInterface`
- Signature:
  ```
  public function supports(Request $request): bool;
  public function handle(Request $request, SessionInterface $session): Response|Error;
  ```
  Generic `@template TResult` annotation for `Response<TResult>`.
- Dispatcher invariants (**critical for `CustomCallToolHandler`**):
  - In 0.4, `Protocol::processRequest()` (see
    `/var/www/html/vendor/mcp/sdk/src/Server/Protocol.php`) iterates over the
    `$this->requestHandlers` array and invokes the **first** handler whose
    `supports()` returns true. That iteration order is the order handlers
    were added via `Builder::addRequestHandler()` / `addRequestHandlers()`.
  - `Builder::build()` constructs the handler list by merging **user-added
    handlers first** and then appending the SDK's built-in handlers
    (`CallToolHandler`, `GetPromptHandler`, etc.). So a custom
    `CustomCallToolHandler` registered via `$builder->addRequestHandler()` is
    **guaranteed to come before the SDK's `CallToolHandler`** in the
    dispatch list.
  - This preserves the module's load-bearing invariant: `CustomCallToolHandler`
    still short-circuits all `tools/call` requests before the SDK dispatcher
    reaches `CallToolHandler`. **No code change required in Task 002 for
    the dispatch path.**
  - Side note: the SDK's `CallToolHandler` in 0.4 validates input against the
    registered tool's `inputSchema` via `SchemaValidator`. Our custom handler
    does not do that. Since we bypass the SDK handler, **we inherit the
    responsibility** to validate inputs ourselves if we want parity. Document,
    do not change behavior in Task 002.
- Call-site impact (F4): none. The `implements RequestHandlerInterface<
  CallToolResult>` docblock on `CustomCallToolHandler` is still accurate.

### `Mcp\Server\Session\SessionInterface`

- Status: **unchanged**
- 0.4 location: `Mcp\Server\Session\SessionInterface`
- Methods: `getId(): Uuid`, `save(): bool`, `get(string, mixed = null)`,
  `set(string, mixed, bool $overwrite = true)`, `has(string): bool`,
  `forget(string)`, `clear()`, `pull(string, mixed = null)`, `all(): array`,
  `hydrate(array)`, `getStore(): SessionStoreInterface`. Extends
  `\JsonSerializable`. Dot-notation supported throughout.
- Call-site impact (F4, F15): none. `CustomCallToolHandler::handle()` uses
  the `SessionInterface $session` parameter but does not call any method on
  it directly (only passes to `new ClientGateway($session)`).

### `Mcp\Server\Session\SessionStoreInterface`

- Status: **unchanged**
- 0.4 location: `Mcp\Server\Session\SessionStoreInterface`
- Methods: `exists(Uuid): bool`, `read(Uuid): string|false`,
  `write(Uuid, string): bool`, `destroy(Uuid): bool`, `gc(): Uuid[]`. Full
  contract identical to 0.1.
- Call-site impact (F1, F11): none. `DatabaseSessionStore` implements all
  five methods with the exact matching signatures. The `symfony/polyfill-uuid`
  1.35 -> 1.36 bump does not change the `Uuid` API.

### `Mcp\Server\Transport\StdioTransport`

- Status: **signature-changed** (additive)
- 0.4 location: `Mcp\Server\Transport\StdioTransport`
- Constructor: `__construct($input = STDIN, $output = STDOUT,
  ?LoggerInterface $logger = null, RunnerControlInterface $runnerControl =
  new RunnerControl())`. `$runnerControl` was added in 0.2.1 to let callers
  break out of the listen loop.
- Call-site impact (F2): `new StdioTransport()` with zero args still works.
  No code change required. Optional enhancement: pass a `RunnerControl` if we
  want clean shutdown from a signal handler - **not in scope for this plan.**

### `Mcp\Server\Transport\StreamableHttpTransport`

- Status: **signature-changed** (additive + reorder)
- 0.4 location: `Mcp\Server\Transport\StreamableHttpTransport`
- Constructor: `__construct(ServerRequestInterface $request,
  ?ResponseFactoryInterface $responseFactory = null,
  ?StreamFactoryInterface $streamFactory = null, array $corsHeaders = [],
  ?LoggerInterface $logger = null, iterable $middleware = [])`. The
  `$middleware` param is new.
- Call-site impact (F3): `McpServerController::handle()` constructs
  `new StreamableHttpTransport($psr_request, $response_factory,
  $stream_factory, [], $logger)` (positionally). 0.4 adds `$middleware` after
  logger, so our construction still works with five positional args. If any
  PSR-15 middleware is added in Task 005, use named args or append.

---

## Contract changes

### `RequestHandlerInterface` + dispatcher invariants

- Interface contract: **unchanged** between 0.1 and 0.4 (see symbol entry
  above).
- Dispatch order: **preserved** - user-registered handlers are tried before
  the SDK built-ins, because `Builder::build()` prepends
  `$this->requestHandlers` to the built-in handler array. This is the
  invariant that makes `CustomCallToolHandler` safe.
- Important behavioural delta in 0.4 SDK's own `CallToolHandler` (we bypass
  it, so only informational):
  - Validates `$arguments` against `$reference->tool->inputSchema` via
    `SchemaValidator`.
  - Injects `$arguments['_session']` and `$arguments['_request']` before
    calling the reference handler - used for argument injection of
    `RequestContext`/`SessionInterface`. Names `$_session`/`$_request`
    are **reserved** in tool handler signatures since 0.2.2.
  - Catches `ToolCallException` separately from general `Throwable` and
    wraps the former into a `CallToolResult::error([new TextContent(...)])`.
- Action for Task 002: verify `CustomCallToolHandler` continues to short-
  circuit before `CallToolHandler`. No signature change required.

### `SessionStoreInterface` / `SessionInterface`

- Both interfaces: **unchanged** between 0.1 and 0.4.
- `DatabaseSessionStore` in the module is compliant with no edits needed.
- Session lifecycle: `SessionFactory` still defaults to `new SessionFactory()`
  in `Builder::setSession()`. Our factory call
  `$builder->setSession($this->sessionStore)` still works.
- TTL: `Builder::setSession(store, factory, ttl = 3600)` - we pass only
  the store, using the 3600s default. No change.

### DTO wire format

- **`CallToolRequest`**: wire shape `{"name": string, "arguments": object}`
  under JSON-RPC `method: "tools/call"`. **Unchanged** on the wire.
- **`CallToolResult`**: wire shape in 0.4:
  ```
  {
    "content": [...],
    "isError": bool,
    "structuredContent"?: object,
    "_meta"?: object
  }
  ```
  `structuredContent` is new in 0.3. `isError` is now always emitted (was
  optional in 0.1 - minor wire-compatibility note but still valid MCP).
  `_meta` emitted when set (new). **Backward-compatible** with existing
  clients.
- **`TextContent`**: wire shape `{"type": "text", "text": string,
  "annotations"?: object}`. **Unchanged**.
- **JSON-RPC envelopes** (`Request`, `Response`, `Notification`, `Error`):
  `jsonrpc: "2.0"`, `id`, `method`, `params`, `result`, `error`. All
  **unchanged** on the wire.
- **Conclusion**: no downstream consumer (Claude Desktop, Cline, etc.) needs
  to adapt. The only additive fields (`structuredContent`, `_meta`, `icons`)
  are emitted only when non-null.

---

## Lockfile notes

Lockfile diff (`git diff composer.lock` at `/var/www/html`):

| Package | Before | After | Reason |
|---------|--------|-------|--------|
| `mcp/sdk` | v0.1.0 | v0.4.0 | the bump we asked for |
| `symfony/polyfill-uuid` | v1.35.0 | v1.36.0 | pulled in transitively via `symfony/uid`; minor bump, benign |

No unexpected packages changed. License on `mcp/sdk` changed from MIT to
Apache-2.0 upstream - **worth flagging** (still OSI-approved, still
permissive, still compatible with GPLv2+, but document in README / LICENSE
attribution in Task 004 if we ship third-party notices).

---

## Blockers

**None** for the bump itself. `composer update mcp/sdk --with-all-dependencies`
resolved cleanly.

Known call-site breakages that tasks 002-004 must fix (**not** fixed in
this task per scope):

1. `Mcp\Server\Builder::addLoaders()` now takes `iterable`, not variadic.
   `McpServerFactory::registerPrompts()` calls `$builder->addLoaders(
   $prompt_loader)` with a single object - must become
   `$builder->addLoader($prompt_loader)` (singular method) or wrap in an
   array. **Task 002.**

2. `McpServerController.php` uses the `Request` class name both for
   `Mcp\Schema\JsonRpc\Request` (not imported) and `Symfony\Component\
   HttpFoundation\Request`. No actual conflict - just be aware when adding
   imports in Task 002/005.

3. No other call-site breakage is expected. The in-scope files compile
   against v0.4.0 of the SDK without source changes for the imports they use,
   modulo the `addLoaders` -> `addLoader` fix above.

Recommendations for Task 004 (docs refresh):

- Update `references/sdk/index.md` and sub-pages to reference v0.4 class
  paths. In particular, confirm that `MessageFactory` is `Mcp\JsonRpc\
  MessageFactory` (moved out of `Mcp\Server\*` in 0.2) if any doc referenced
  its old location.
- Note that `ClientGateway` argument injection was removed in 0.2; our
  manual `new ClientGateway($session)` in `CustomCallToolHandler` and the
  `ClientGatewayAwareInterface`/`McpToolSamplingTrait` pattern are the
  intended way to access the gateway from our custom dispatch path.
