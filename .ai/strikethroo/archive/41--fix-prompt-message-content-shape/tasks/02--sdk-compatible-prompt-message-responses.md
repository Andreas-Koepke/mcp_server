---
id: 2
group: "prompt-response-shape"
dependencies: [1]
status: "completed"
created: 2026-06-25
skills:
  - drupal-testing
  - php
---
# SDK-compatible prompt message responses

## Objective
Ensure configured prompts return ordered SDK-compatible prompt messages for
single-message and multi-message prompts, including alternating roles.

## Skills Required
Drupal testing and PHP implementation skills are required to update
`PromptConfigHandler`, functional coverage, fixtures, and verification without
testing unrelated framework behavior.

## Acceptance Criteria
- [ ] `PromptConfigHandler` returns an ordered list of prompt messages where
  each item has a scalar `role` and one typed `content` block.
- [ ] Multiple configured messages are returned as multiple SDK prompt messages
  in configured order; messages are not grouped by role or concatenated.
- [ ] A prompt with alternating `user` and `assistant` messages is covered by
  functional or integration coverage and preserves role order.
- [ ] The JSON-RPC `prompts/get` response for the covered prompt has
  `result.messages[*].content.type` and no JSON array string in
  `content.text`.
- [ ] Run
  `cd /var/www/html && vendor/bin/phpunit --filter McpServerFunctionalTest web/modules/contrib/mcp_server/`;
  the command exits 0.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
Keep the change scoped to `PromptConfigHandler`, prompt fixtures, and the
existing module-owned prompt tests. Do not change tool result serialization or
the MCP SDK. Do not add extra Functional or FunctionalJavaScript test classes;
extend the existing single functional test method structure with helpers if
needed.

## Input Dependencies
Task 1 must provide the updated single-content prompt config contract and
fixtures.

## Output Artifacts
- Updated `src/Capability/Handler/PromptConfigHandler.php` if needed.
- Updated prompt fixture containing at least one alternating-role prompt.
- Updated prompt-related test assertions in
  `tests/src/Functional/McpServerFunctionalTest.php` or an existing narrower
  test file.
- PHPUnit verification output for the prompt functional coverage.

## Implementation Notes
<details>
<summary>Execution guidance</summary>

Test what this module does, not what the framework or SDK already guarantees.
Meaningful tests verify custom business logic, critical paths, and edge cases
specific to this application. Do not test third-party library behavior, Drupal
config import mechanics, simple static configuration, or trivial getters.

Inspect the current `prompts/list`, `prompts/get`, and `callMcp()` helper usage
in `tests/src/Functional/McpServerFunctionalTest.php`. Add the smallest
coverage that proves this module returns multiple configured prompt messages
with roles and typed content intact.

Use a fixture shape like:

```yaml
messages:
  -
    role: user
    content:
      type: text
      text: 'First user instruction'
  -
    role: assistant
    content:
      type: text
      text: 'Assistant context'
  -
    role: user
    content:
      type: text
      text: 'Second user instruction'
```

Assertions should verify the response order and that every `content` value is a
typed block with top-level `type`. Also assert that the text field is not a
JSON array string for typed text content, which is the user-visible failure this
plan fixes.

</details>
