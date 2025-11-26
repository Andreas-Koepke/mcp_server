---
id: 2
group: "infrastructure-removal"
dependencies: [1]
status: "completed"
created: 2025-11-27
skills:
  - php
  - drupal
---
# Update Controller to Remove Custom Streaming Logic

## Objective

Remove custom streaming detection and handling from `McpServerController` since the SDK transport now handles SSE automatically.

## Skills Required

- PHP
- Drupal controller patterns

## Acceptance Criteria

- [ ] `isStreamingResult()` method removed from controller (if exists)
- [ ] `handleStreamingResponse()` method removed from controller (if exists)
- [ ] `handleClientResponse()` method removed from controller (if exists)
- [ ] `isResponse()` check removed from controller (if exists)
- [ ] Any imports of removed classes cleaned up
- [ ] Controller still handles standard MCP requests correctly
- [ ] No PHP syntax errors
- [ ] Existing tests pass

## Technical Requirements

Review `src/Controller/McpServerController.php` and remove:
- Any detection of `StreamingResult` return values
- Any custom SSE streaming logic
- Any client response handling for sampling/elicitation
- Unused imports from deleted namespaces

The SDK's transport layer (via `McpServerFactory`) handles all streaming automatically.

## Input Dependencies

Task 1: Obsolete infrastructure removed

## Output Artifacts

- Simplified `McpServerController.php` without custom streaming logic

## Implementation Notes

- The controller should now simply pass requests to the SDK server
- SDK handles SSE streaming via its transport layer
- Verify controller still works for tools/lists/resources/prompts endpoints
