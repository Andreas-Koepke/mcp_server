# Plan: Migrate to SDK's ClientGateway for Sampling

## Executive Summary

Migrate from the custom `SamplingCoordinator`/`ElicitationCoordinator`
implementation to the MCP SDK's built-in `ClientGateway` for sampling. This
simplifies code, aligns with the official SDK, and reduces maintenance burden.

**Decision**: Remove both custom sampling AND elicitation - use SDK's
`ClientGateway` for sampling, drop elicitation entirely.

---

## Important: No Event Loop Required

The SDK does **NOT** use ReactPHP, Amp, or any event loop. It uses:

- **PHP 8.1+ native Fibers** for cooperative multitasking
- **Blocking polling** with `usleep(100000)` (100ms intervals)
- **Session storage** for cross-request communication

This is architecturally **very similar** to our current custom implementation.

---

## Current Architecture vs SDK Approach

### Current Custom Implementation

```
┌─────────────────────────────────────────────────────────────────────────┐
│                          Tool Execution                                  │
├─────────────────────────────────────────────────────────────────────────┤
│ 1. Tool calls SamplingCoordinator::requestCompletion()                  │
│ 2. Coordinator creates DB record in mcp_pending_request                 │
│ 3. Returns StreamingResult with _streaming: true flag                   │
│ 4. Controller detects flag, creates SSE response                        │
│ 5. SSE polls database for response via PendingRequestRepository         │
│ 6. Client sends response via separate HTTP POST to same endpoint        │
│ 7. Controller::handleClientResponse() stores in database                │
│ 8. SSE stream detects response, emits to client, completes              │
└─────────────────────────────────────────────────────────────────────────┘
```

### SDK ClientGateway Approach

```
┌─────────────────────────────────────────────────────────────────────────┐
│                          Tool Execution                                  │
├─────────────────────────────────────────────────────────────────────────┤
│ 1. Tool receives ClientGateway via argument injection                   │
│ 2. Tool calls $gateway->sample($message, $maxTokens, $timeout)          │
│ 3. ClientGateway suspends Fiber via Fiber::suspend()                    │
│ 4. Transport detects suspended Fiber, creates SSE response              │
│ 5. SSE loop: blocking while() with usleep(100ms) polling                │
│ 6. Client sends JSON-RPC response via SEPARATE HTTP POST                │
│ 7. Protocol::handleResponse() stores in SESSION (not same connection)   │
│ 8. SSE loop polls session, finds response, resumes Fiber                │
│ 9. Tool receives CreateSamplingMessageResult, continues execution       │
└─────────────────────────────────────────────────────────────────────────┘
```

**Note**: Both approaches use blocking polling and separate HTTP requests for
responses. The SDK just wraps this in Fibers for cleaner syntax.

---

## Comparison

| Aspect                  | Current Custom              | SDK ClientGateway              |
| ----------------------- | --------------------------- | ------------------------------ |
| **State Storage**       | Database table              | Session store                  |
| **Async Mechanism**     | Custom StreamingResult      | PHP Fibers                     |
| **Polling**             | usleep() in custom SSE loop | usleep(100ms) in SDK transport |
| **Response Path**       | Separate HTTP POST          | Separate HTTP POST (same!)     |
| **Code Complexity**     | ~600 lines custom           | ~50 lines integration          |
| **Elicitation Support** | ✅ Yes                      | ❌ No (not in SDK)             |
| **Sampling Support**    | ✅ Yes                      | ✅ Yes                         |
| **Multi-Server**        | ✅ Works (shared DB)        | ⚠️ Needs shared session store  |
| **Persistence**         | ✅ Survives PHP restart     | ⚠️ Depends on session store    |
| **Maintenance**         | Higher (custom code)        | Lower (SDK handles it)         |

**Key insight**: Both approaches are fundamentally the same - blocking polling
with separate HTTP requests. The SDK just provides a cleaner Fiber-based API.

**Good news**: We already have `DatabaseSessionStore` implementing the SDK's
`SessionStoreInterface` and wired into `McpServerFactory`. The SDK's
`ClientGateway` will automatically use our database for state management!

---

## Migration Tasks

### Phase 1: Prerequisites

#### Task 1.1: Verify Session Store Compatibility

- Current `DbSessionManager` implements `SessionStoreInterface`
- Confirm it's passed to `Server::builder()->setSession()`
- Verify session persistence works across requests

#### Task 1.2: Check Client Compatibility

- Verify MCP Inspector supports sampling responses on SSE connection
- Check if Claude Desktop client handles sampling correctly
- Document any client-side requirements

---

### Phase 2: Modify Tool Execution to Support ClientGateway Injection

#### Task 2.1: Update CustomCallToolHandler

The current handler intercepts tool calls but doesn't inject `ClientGateway`:

```php
// Current: src/Handler/CustomCallToolHandler.php
public function handle(Request $request, SessionInterface $session): Response|Error {
    $result = $this->bridge->executeMcpTool($tool_name, $arguments);
    // No ClientGateway injection
}
```

**Required Change**: Create a `ClientGateway` instance and pass it to tool
execution. The SDK provides injection via `ClientAwareInterface` or argument
injection.

**Option A**: Let SDK handle tool calls (remove CustomCallToolHandler)

- Pro: Full SDK integration, less custom code
- Con: Loses the bridge pattern that avoids reflection

**Option B**: Inject ClientGateway manually in CustomCallToolHandler

- Pro: Keeps current bridge architecture
- Con: More custom code to maintain

#### Task 2.2: Update McpBridgeService::executeMcpTool()

Add `ClientGateway` parameter to tool execution:

```php
public function executeMcpTool(
    string $tool_id,
    array $arguments,
    ?ClientGateway $gateway = NULL,  // Add this
): mixed {
    // Pass gateway to Tool API plugin execution
}
```

---

### Phase 3: Update Tool Plugins to Use ClientGateway

#### Task 3.1: Create Base Trait for Sampling Support

```php
trait McpToolSamplingTrait {
    protected ?ClientGateway $gateway = NULL;

    public function setClientGateway(ClientGateway $gateway): void {
        $this->gateway = $gateway;
    }

    protected function sample(
        string|array $message,
        int $maxTokens = 1000,
        int $timeout = 120,
        array $options = [],
    ): CreateSamplingMessageResult {
        if (!$this->gateway) {
            throw new \RuntimeException('ClientGateway not available');
        }
        return $this->gateway->sample($message, $maxTokens, $timeout, $options);
    }
}
```

#### Task 3.2: Document Tool Implementation Pattern

Tools that need sampling would implement:

```php
class MyTool extends ToolBase {
    use McpToolSamplingTrait;

    public function execute(array $arguments): mixed {
        // Use sampling
        $result = $this->sample('Analyze: ' . $arguments['text']);
        return $result->content->text;
    }
}
```

---

### Phase 4: Remove Custom Sampling Infrastructure

#### Task 4.1: Deprecate Custom Classes

Mark for removal after migration:

- `src/Sampling/SamplingCoordinator.php`
- `src/Sampling/SamplingInstruction.php`
- `src/Sampling/SamplingResponse.php`
- `src/Sampling/StreamingResult.php`

#### Task 4.2: Update Controller

Remove custom streaming detection in `McpServerController`:

- Remove `isStreamingResult()` method
- Remove `handleStreamingResponse()` method
- SDK's transport handles SSE automatically

#### Task 4.3: Clean Up Database (Optional)

The `mcp_pending_request` table may still be needed for elicitation.
If elicitation is also removed, drop the table.

---

### Phase 5: Remove Elicitation Feature

**Decision**: Remove all elicitation code entirely.

#### Task 5.1: Remove Elicitation Classes

- `src/Elicitation/ElicitationCoordinator.php`
- `src/Elicitation/ElicitationPrompt.php`
- `src/Elicitation/ElicitationResponse.php`

#### Task 5.2: Remove Streaming Infrastructure

- `src/Streaming/StreamingResult.php`
- `src/Streaming/StreamingResponseEmitter.php`

#### Task 5.3: Remove Database Infrastructure

- Drop `mcp_pending_request` table schema
- Remove `PendingRequest/*` classes
- Remove related services from `mcp_server.services.yml`

#### Task 5.4: Clean Up Controller

- Remove `handleClientResponse()` method
- Remove `isResponse()` check
- Remove `handleStreamingResponse()` method

---

### Phase 6: Testing

#### Task 6.1: Update Unit Tests

- Update `CoordinatorIntegrationTest` - sampling tests move to SDK integration
- Keep elicitation tests if retaining custom implementation

#### Task 6.2: Integration Testing

- Test sampling with MCP Inspector
- Verify SSE stream handles sampling request/response correctly
- Test timeout handling

#### Task 6.3: Update Testing Documentation

- Update `TESTING_SAMPLING_ELICITATION.md` with new flow

---

## Implementation Order

1. **Task 1.1-1.2**: Verify prerequisites (1 hour)
2. **Task 2.1-2.2**: Update handler and bridge (4 hours)
3. **Task 3.1-3.2**: Create trait and document pattern (2 hours)
4. **Task 4.1-4.3**: Remove custom sampling code (2 hours)
5. **Task 5**: Make elicitation decision (discussion)
6. **Task 6.1-6.3**: Update tests and docs (3 hours)

**Total Estimate**: ~12 hours of development + testing

---

## Risks and Mitigations

### Risk 1: Client Compatibility

**Risk**: Clients may not handle sampling responses correctly on SSE.
**Mitigation**: Test with MCP Inspector first; document client requirements.

### Risk 2: Session Persistence

**Risk**: Session store may not persist across PHP process restarts.
**Mitigation**: Current `DbSessionManager` uses database; verify behavior.

### Risk 3: Breaking Existing Tools

**Risk**: Tools using `SamplingCoordinator` directly will break.
**Mitigation**: Provide migration guide; deprecation period.

---

## Files to Modify

### Add/Modify

- `src/Handler/CustomCallToolHandler.php` - inject ClientGateway
- `src/McpBridgeService.php` - accept/pass ClientGateway
- `src/Traits/McpToolSamplingTrait.php` - new helper trait

### Remove (all custom sampling/elicitation infrastructure)

**Sampling Classes:**

- `src/Sampling/SamplingCoordinator.php`
- `src/Sampling/SamplingInstruction.php`
- `src/Sampling/SamplingResponse.php`
- `src/Sampling/StreamingResult.php`

**Elicitation Classes:**

- `src/Elicitation/ElicitationCoordinator.php`
- `src/Elicitation/ElicitationPrompt.php`
- `src/Elicitation/ElicitationResponse.php`

**Streaming Infrastructure:**

- `src/Streaming/StreamingResult.php`
- `src/Streaming/StreamingResponseEmitter.php`

**Pending Request Infrastructure:**

- `src/PendingRequest/PendingRequestId.php`
- `src/PendingRequest/PendingRequestRepository.php`
- `src/PendingRequest/RequestEnvelope.php`
- `src/PendingRequest/ResponseEnvelope.php`

**Database:**

- `mcp_server.install` - remove `mcp_pending_request` table schema

**Tests:**

- `tests/src/Kernel/CoordinatorIntegrationTest.php`
- `tests/src/Kernel/SamplingElicitationServiceWiringTest.php`
- `tests/src/Kernel/SessionIsolationTest.php`
- `tests/src/Kernel/PendingRequestRepositoryTest.php`

**Documentation:**

- `TESTING_SAMPLING_ELICITATION.md` - remove or update

---

## Decisions Made

1. **Migrate sampling to ClientGateway**: ✅ Yes
2. **Elicitation**: Remove feature entirely
3. **Versioning**: Not applicable to this module (unrelated versioning)
