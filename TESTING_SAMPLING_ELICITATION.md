# Testing MCP Sampling & Elicitation with MCP Inspector

## Prerequisites

1. **MCP Inspector Installation**

   ```bash
   npm install -g @modelcontextprotocol/inspector
   ```

2. **Enable Capabilities** (update your Drupal site configuration)
   - Navigate to Configuration → MCP Server Settings
   - Enable sampling and/or elicitation capabilities
   - Or use Drush:

   ```bash
   vendor/bin/drush config:set mcp_server.settings capabilities.sampling true
   vendor/bin/drush config:set mcp_server.settings capabilities.elicitation true
   vendor/bin/drush cache:rebuild
   ```

3. **Get OAuth Token**
   You'll need a valid OAuth bearer token with appropriate scopes. Generate one through your OAuth client or use the simple_oauth module's token endpoint.

## Starting MCP Inspector

```bash
# Basic connection (replace with your actual endpoint and token)
mcp-inspector \
  --url "https://drupal-contrib.ddev.site/mcp" \
  --header "Authorization: Bearer YOUR_TOKEN_HERE"
```

## Test 1: Verify Session Initialization

Before testing sampling/elicitation, verify the session is properly initialized with capabilities:

1. In MCP Inspector, look at the "Initialize" response
2. Verify you see capabilities listed:
   ```json
   {
     "capabilities": {
       "sampling": {},
       "elicitation": {}
     }
   }
   ```

## Test 2: Test Sampling (LLM Completion Request)

### Create a Test Tool That Uses Sampling

First, create a simple Drupal custom tool that requests sampling:

```php
// In your custom module or via Drush PHP
use Drupal\mcp_server\Sampling\SamplingCoordinator;
use Drupal\mcp_server\Sampling\SamplingInstruction;

// This would typically be in a tool handler
$coordinator = \Drupal::service('mcp_server.sampling_coordinator');
$session = /* get from context */;

$instruction = new SamplingInstruction(
  messages: [
    [
      'role' => 'user',
      'content' => [
        'type' => 'text',
        'text' => 'Analyze this data and suggest next steps: [your data here]',
      ],
    ],
  ],
  modelPreferences: [
    'hints' => [
      ['name' => 'claude-3-5-sonnet-20241022'],
    ],
  ],
  systemPrompt: 'You are a helpful data analyst.',
  maxTokens: 1000
);

$result = $coordinator->requestCompletion($instruction, $session);
```

### Testing Flow

1. **Call the tool** that triggers sampling in MCP Inspector
2. **Watch for SSE stream**: You should see:
   ```
   event: request
   data: {"correlationId":"...", "method":"sampling/createMessage", "params":{...}}
   ```
3. **MCP Inspector should prompt you** for the completion
4. **Provide a response** (MCP Inspector will handle this automatically or allow you to input)
5. **Verify the tool receives the response** and completes

### Expected Behavior

- Initial tool call starts executing
- SSE stream opens with `Content-Type: text/event-stream`
- Request event emitted with sampling details
- Keep-alive comments sent every ~3 seconds
- Response event emitted when client responds
- Done event signals completion
- Tool execution resumes with LLM response

## Test 3: Test Elicitation (User Input Request)

### Create a Test Tool That Uses Elicitation

```php
use Drupal\mcp_server\Elicitation\ElicitationCoordinator;
use Drupal\mcp_server\Elicitation\ElicitationPrompt;

$coordinator = \Drupal::service('mcp_server.elicitation_coordinator');
$session = /* get from context */;

// Text input
$prompt = new ElicitationPrompt(
  type: 'text',
  title: 'Enter your name',
  description: 'Please provide your full name'
);

// Or select input
$prompt = new ElicitationPrompt(
  type: 'select',
  title: 'Choose an option',
  description: 'Select your preferred action',
  options: [
    ['value' => 'create', 'label' => 'Create new'],
    ['value' => 'update', 'label' => 'Update existing'],
    ['value' => 'delete', 'label' => 'Delete'],
  ]
);

$result = $coordinator->requestInput($prompt, $session);
```

### Testing Flow

1. **Call the tool** that triggers elicitation
2. **Watch for SSE stream** with elicitation request
3. **MCP Inspector presents the prompt** to you
4. **Provide your response** through the Inspector UI
5. **Verify the tool receives the input** and continues

### Expected Behavior

- SSE stream with elicitation/prompt event
- Inspector displays the prompt UI based on type (text/select/multi-select)
- Your response is sent back to the server
- Tool execution resumes with your input

## Test 4: Test Timeout Behavior

To test timeout handling:

1. **Trigger a sampling/elicitation request**
2. **Don't respond** within the timeout window (25s for sampling, 60s for elicitation)
3. **Verify timeout error**:
   ```
   event: error
   data: {"code": -32002, "message": "Request timed out", "data": {...}}
   ```
4. **Check cron cleanup**: Run `vendor/bin/drush cron` and verify expired requests are marked

## Test 5: Test Cross-Session Security

To verify session isolation:

1. **Start two separate MCP Inspector sessions** with different OAuth tokens
2. **Trigger sampling in Session A**
3. **Try to respond with Session B's token** (send POST to /mcp with Session B token but Session A's correlation ID)
4. **Verify rejection**: Should get 403 error with "Session mismatch"

## Monitoring & Debugging

### Watch Logs

```bash
# Watch Drupal logs
vendor/bin/drush watchdog:tail --filter=mcp_server

# Look for:
# - "Starting SSE stream for correlation X"
# - "Response accepted for correlation X"
# - "SSE stream completed for correlation X"
# - "Response rejected: ..." (for security violations)
```

### Check Database

```bash
# View pending requests
vendor/bin/drush sql:query "SELECT * FROM mcp_pending_request ORDER BY id DESC LIMIT 10"

# Watch status transitions
vendor/bin/drush sql:query "SELECT correlation_id, request_type, status, FROM_UNIXTIME(expires_at) as expires FROM mcp_pending_request"
```

### Network Inspection

Use browser DevTools or curl to observe the SSE stream:

```bash
curl -N \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"jsonrpc":"2.0","method":"tools/call","params":{"name":"your_tool"},"id":1}' \
  https://drupal-contrib.ddev.site/mcp
```

Watch for:

- `Content-Type: text/event-stream`
- `Cache-Control: no-cache`
- `: keep-alive` comments every 3 seconds

## Troubleshooting

### Issue: Session doesn't show capabilities

**Fix**: Verify JWT session manager is properly initialized and capabilities are in config

### Issue: "Authentication required" error

**Fix**: Check OAuth token is valid and has required scopes

### Issue: Timeout too short/long

**Fix**: Adjust configuration:

```bash
vendor/bin/drush config:set mcp_server.settings pending.sampling_timeout 30
vendor/bin/drush config:set mcp_server.settings pending.elicitation_timeout 120
```

### Issue: Keep-alive not received

**Fix**: Check nginx buffering is disabled (`X-Accel-Buffering: no` header)

### Issue: Responses not routing correctly

**Fix**: Check correlation IDs in logs, verify JTI matching

## Success Criteria

✅ SSE stream establishes successfully
✅ Initial request event received by client
✅ Keep-alive comments appear every ~3 seconds
✅ Client can respond to requests
✅ Tool execution resumes after response
✅ Timeouts are handled gracefully
✅ Cross-session attempts are rejected
✅ Cron cleanup removes old requests

## Next Steps

Once manual testing is complete:

1. Document any edge cases discovered
2. Consider adding functional tests that simulate MCP Inspector behavior
3. Monitor production usage patterns
4. Prepare for client support rollout (Claude Desktop, Claude Code)
