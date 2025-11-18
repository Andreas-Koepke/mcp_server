<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * Functional tests for MCP Prompt Configuration CRUD workflow.
 *
 * Tests the complete lifecycle of prompt configurations including UI creation,
 * editing, status toggling, permission checks, and discovery service
 * integration.
 *
 * @group mcp_server
 */
final class McpPromptConfigTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'user',
    'system',
    'simple_oauth',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests the complete CRUD workflow for prompt configurations.
   *
   * This single test method verifies:
   * - List page access and empty state
   * - Creating prompts with arguments and messages
   * - Reading prompts from list and discovery service
   * - Updating prompts and verifying persistence
   * - Status toggling and discovery service filtering
   * - Permission checks for UI and discovery access
   * - Deleting prompts and verifying removal.
   */
  public function testPromptCrudWorkflow(): void {
    // Setup: Create user with required permissions.
    $admin_user = $this->drupalCreateUser([
      'administer mcp prompt configurations',
      'access mcp server prompts',
    ]);
    $this->drupalLogin($admin_user);

    // List page: Navigate to prompts list and verify empty state.
    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('MCP Prompt Configurations');
    $this->assertSession()->pageTextContains('There are no MCP prompt configurations yet.');

    // Create: Create entity programmatically to bypass AJAX issues in tests.
    $storage = $this->container->get('entity_type.manager')->getStorage('mcp_prompt_config');
    $prompt = $storage->create([
      'id' => 'test_prompt',
      'label' => 'Test Prompt',
      'title' => 'Test Prompt Title',
      'description' => 'This is a test prompt for functional testing.',
      'status' => TRUE,
      'arguments' => [
        [
          'label' => 'Query',
          'machine_name' => 'query',
          'description' => 'The search query',
          'required' => TRUE,
        ],
        [
          'label' => 'Limit',
          'machine_name' => 'limit',
          'description' => 'Maximum number of results',
          'required' => FALSE,
        ],
      ],
      'messages' => [],
    ]);
    $prompt->save();

    // Read: Navigate to list and verify prompt appears with correct data.
    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->pageTextContains('Test Prompt');
    $this->assertSession()->pageTextContains('Enabled');

    // Verify discovery service returns the prompt.
    $bridge_service = $this->container->get('mcp_server.bridge');
    $enabled_prompts = $bridge_service->getEnabledPrompts();

    $this->assertArrayHasKey('Test Prompt', $enabled_prompts);
    $prompt_data = $enabled_prompts['Test Prompt'];

    $this->assertEquals('Test Prompt', $prompt_data['name']);
    $this->assertEquals('Test Prompt Title', $prompt_data['title']);
    $this->assertEquals('This is a test prompt for functional testing.', $prompt_data['description']);

    // Verify arguments with new label and machine_name fields.
    $this->assertCount(2, $prompt_data['arguments']);
    $this->assertEquals('Query', $prompt_data['arguments'][0]['label']);
    $this->assertEquals('query', $prompt_data['arguments'][0]['machine_name']);
    $this->assertEquals('The search query', $prompt_data['arguments'][0]['description']);
    $this->assertTrue($prompt_data['arguments'][0]['required']);
    $this->assertEquals('Limit', $prompt_data['arguments'][1]['label']);
    $this->assertEquals('limit', $prompt_data['arguments'][1]['machine_name']);
    $this->assertEquals('Maximum number of results', $prompt_data['arguments'][1]['description']);
    $this->assertFalse($prompt_data['arguments'][1]['required']);

    // Verify messages (should be empty since we didn't add any).
    $this->assertCount(0, $prompt_data['messages']);

    // Update: Edit prompt and change title.
    $this->clickLink('Edit');
    $this->assertSession()->statusCodeEquals(200);

    // Change title.
    $edit = [
      'title' => 'Updated Test Prompt Title',
    ];
    $this->submitForm($edit, 'Save');

    // Verify changes persisted.
    $this->assertSession()->pageTextContains('Updated MCP prompt configuration Test Prompt.');

    // Clear cache and verify via discovery service.
    $this->container->get('cache.default')->deleteAll();
    $updated_prompt = $bridge_service->getMcpPrompt('Test Prompt');

    $this->assertEquals('Updated Test Prompt Title', $updated_prompt['title']);
    $this->assertCount(2, $updated_prompt['arguments']);
    $this->assertEquals('Query', $updated_prompt['arguments'][0]['label']);
    $this->assertEquals('query', $updated_prompt['arguments'][0]['machine_name']);

    // Status: Disable the prompt.
    $this->clickLink('Edit');
    $this->submitForm(['status' => FALSE], 'Save');
    $this->assertSession()->pageTextContains('Updated MCP prompt configuration Test Prompt.');

    // Verify discovery service respects disabled status.
    $this->container->get('cache.default')->deleteAll();
    $enabled_prompts_after_disable = $bridge_service->getEnabledPrompts();
    $this->assertArrayNotHasKey('Test Prompt', $enabled_prompts_after_disable);

    $disabled_prompt = $bridge_service->getMcpPrompt('Test Prompt');
    $this->assertNull($disabled_prompt, 'Disabled prompt should not be returned by discovery service.');

    // Re-enable the prompt.
    $this->clickLink('Edit');
    $this->submitForm(['status' => TRUE], 'Save');

    // Verify it's back in discovery.
    $this->container->get('cache.default')->deleteAll();
    $enabled_prompts_after_enable = $bridge_service->getEnabledPrompts();
    $this->assertArrayHasKey('Test Prompt', $enabled_prompts_after_enable);

    // Permissions: Logout and verify access denied.
    $this->drupalLogout();

    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalGet('/admin/config/services/mcp-server/prompts/add');
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalGet('/admin/config/services/mcp-server/prompts/test_prompt/edit');
    $this->assertSession()->statusCodeEquals(403);

    // Test discovery service blocks unauthorized users.
    // The discovery service checks 'access mcp server prompts' permission.
    $unauthorized_prompts = $bridge_service->getEnabledPrompts();
    $this->assertEmpty($unauthorized_prompts, 'Unauthorized users should not see prompts.');

    $unauthorized_prompt = $bridge_service->getMcpPrompt('Test Prompt');
    $this->assertNull($unauthorized_prompt, 'Unauthorized users should not get individual prompts.');

    // Log back in as admin.
    $this->drupalLogin($admin_user);

    // Delete: Remove the prompt.
    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->clickLink('Delete');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Are you sure you want to delete the MCP prompt configuration Test Prompt?');

    $this->submitForm([], 'Delete');
    $this->assertSession()->pageTextContains('has been deleted.');

    // Verify gone from list (check for the empty state message).
    $this->assertSession()->pageTextContains('There are no MCP prompt configurations yet.');

    // Verify gone from discovery.
    $this->container->get('cache.default')->deleteAll();
    $prompts_after_delete = $bridge_service->getEnabledPrompts();
    $this->assertArrayNotHasKey('Test Prompt', $prompts_after_delete);

    $deleted_prompt = $bridge_service->getMcpPrompt('Test Prompt');
    $this->assertNull($deleted_prompt, 'Deleted prompt should not be in discovery service.');
  }

}
