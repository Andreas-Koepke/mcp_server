---
id: 3
group: "testing"
dependencies: [2]
status: "pending"
created: 2025-01-17
skills:
  - php
  - phpunit
---
# Add Integration Tests for Argument Descriptions

## Objective
Create integration tests that verify argument descriptions and titles are properly exposed via the MCP protocol using the new custom handler.

## Skills Required
- PHPUnit testing
- MCP protocol testing

## Acceptance Criteria
- [ ] Test verifies argument descriptions appear in `prompts/get` responses
- [ ] Test verifies title field is properly exposed distinct from name
- [ ] Test validates all argument metadata (name, description, required)
- [ ] Regression test ensures prompts without arguments still work
- [ ] All tests pass

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

<details>
<summary>Detailed Implementation Specifications</summary>

### Test Method
Add to `tests/src/Functional/McpServerFunctionalTest.php`:
```php
/**
 * Tests that argument descriptions are properly exposed.
 */
public function testPromptArgumentDescriptionsExposed(): void {
  // Create test prompt with described arguments
  $prompt = McpPromptConfig::create([
    'id' => 'test_with_descriptions',
    'label' => 'Test Prompt With Descriptions',
    'title' => 'Human Readable Test Title',
    'description' => 'A test prompt with argument descriptions',
    'arguments' => [
      [
        'name' => 'player_level',
        'description' => 'Skill level of the player (beginner, intermediate, advanced)',
        'required' => TRUE,
      ],
      [
        'name' => 'court_surface',
        'description' => 'Type of court surface (clay, grass, hard)',
        'required' => FALSE,
      ],
    ],
    'messages' => [
      [
        'role' => 'user',
        'content' => [
          ['type' => 'text', 'text' => 'Test message'],
        ],
      ],
    ],
    'status' => TRUE,
  ]);
  $prompt->save();

  // Make prompts/get request
  $request = new GetPromptRequest(
    id: RequestId::random(),
    name: 'Test Prompt With Descriptions'
  );

  $response = $this->sendMcpRequest($request);

  // Verify response structure
  $this->assertInstanceOf(GetPromptResult::class, $response);

  // Verify title is exposed
  $responseData = $response->toArray();
  $this->assertEquals('Human Readable Test Title', $responseData['title']);

  // Verify arguments with descriptions
  $this->assertArrayHasKey('arguments', $responseData);
  $this->assertCount(2, $responseData['arguments']);

  // Verify first argument
  $arg1 = $responseData['arguments'][0];
  $this->assertEquals('player_level', $arg1['name']);
  $this->assertEquals('Skill level of the player (beginner, intermediate, advanced)', $arg1['description']);
  $this->assertTrue($arg1['required']);

  // Verify second argument
  $arg2 = $responseData['arguments'][1];
  $this->assertEquals('court_surface', $arg2['name']);
  $this->assertEquals('Type of court surface (clay, grass, hard)', $arg2['description']);
  $this->assertFalse($arg2['required']);
}
```

### Additional Test Cases
- Prompt with arguments but no descriptions (description should be null)
- Prompt with no title (title should be null)
- Prompt with no arguments at all (regression test)

</details>

## Input Dependencies
- Completed Tasks 1 & 2: Custom handler implemented and factory removed
- Existing MCP functional test infrastructure

## Output Artifacts
- Updated `tests/src/Functional/McpServerFunctionalTest.php`

## Implementation Notes
- **Test Focus**: Verify the MCP protocol response contains proper metadata - this is integration testing, not unit testing
- **Regression**: Ensure existing prompts without descriptions don't break
- **Protocol Compliance**: Response structure must match MCP specification exactly
