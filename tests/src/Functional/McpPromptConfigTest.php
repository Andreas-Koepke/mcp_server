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

    // Create: Fill form with basic fields, 2 arguments, and 2 messages.
    $this->drupalGet('/admin/config/services/mcp-server/prompts/add');
    $this->assertSession()->statusCodeEquals(200);

    // Start by adding arguments and messages first (AJAX operations).
    // Add first argument.
    $this->submitForm([], 'Add argument');
    $this->assertSession()->fieldExists('arguments[0][name]');

    // Add second argument.
    $this->submitForm([], 'Add argument');
    $this->assertSession()->fieldExists('arguments[1][name]');

    // Add first message.
    $this->submitForm([], 'Add message');
    $this->assertSession()->fieldExists('messages[0][role]');

    // Add content to first message.
    $this->submitForm([], 'add_content_0');
    $this->assertSession()->fieldExists('messages[0][content][0][type]');

    // Add second message.
    $this->submitForm([], 'Add message');
    $this->assertSession()->fieldExists('messages[1][role]');

    // Add content to second message.
    $this->submitForm([], 'add_content_1');
    $this->assertSession()->fieldExists('messages[1][content][0][type]');

    // Now fill in all fields and submit.
    $edit = [
      'label' => 'Test Prompt',
      'id' => 'test_prompt',
      'title' => 'Test Prompt Title',
      'description' => 'This is a test prompt for functional testing.',
      'status' => TRUE,
      // Argument 1: required.
      'arguments[0][name]' => 'query',
      'arguments[0][description]' => 'The search query',
      'arguments[0][required]' => TRUE,
      // Argument 2: optional.
      'arguments[1][name]' => 'limit',
      'arguments[1][description]' => 'Maximum number of results',
      'arguments[1][required]' => FALSE,
      // Message 1: text content.
      'messages[0][role]' => 'user',
      'messages[0][content][0][type]' => 'text',
      'messages[0][content][0][text]' => 'Search for: {{query}}',
      // Message 2: resource content.
      'messages[1][role]' => 'assistant',
      'messages[1][content][0][type]' => 'resource',
      'messages[1][content][0][resource][uri]' => 'file:///tmp/results.json',
      'messages[1][content][0][resource][mimeType]' => 'application/json',
      'messages[1][content][0][resource][text]' => 'Search results',
    ];
    $this->submitForm($edit, 'Save');

    // Read: Verify prompt appears in list with correct data.
    $this->assertSession()->addressEquals('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->pageTextContains('Created new MCP prompt configuration Test Prompt.');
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

    // Verify arguments.
    $this->assertCount(2, $prompt_data['arguments']);
    $this->assertEquals('query', $prompt_data['arguments'][0]['name']);
    $this->assertEquals('The search query', $prompt_data['arguments'][0]['description']);
    $this->assertTrue($prompt_data['arguments'][0]['required']);
    $this->assertEquals('limit', $prompt_data['arguments'][1]['name']);
    $this->assertEquals('Maximum number of results', $prompt_data['arguments'][1]['description']);
    $this->assertFalse($prompt_data['arguments'][1]['required']);

    // Verify messages.
    $this->assertCount(2, $prompt_data['messages']);
    $this->assertEquals('user', $prompt_data['messages'][0]['role']);
    $this->assertCount(1, $prompt_data['messages'][0]['content']);
    $this->assertEquals('text', $prompt_data['messages'][0]['content'][0]['type']);
    $this->assertEquals('Search for: {{query}}', $prompt_data['messages'][0]['content'][0]['text']);

    $this->assertEquals('assistant', $prompt_data['messages'][1]['role']);
    $this->assertCount(1, $prompt_data['messages'][1]['content']);
    $this->assertEquals('resource', $prompt_data['messages'][1]['content'][0]['type']);
    $this->assertEquals('file:///tmp/results.json', $prompt_data['messages'][1]['content'][0]['resource']['uri']);
    $this->assertEquals('application/json', $prompt_data['messages'][1]['content'][0]['resource']['mimeType']);
    $this->assertEquals('Search results', $prompt_data['messages'][1]['content'][0]['resource']['text']);

    // Update: Edit prompt and change title, add message.
    $this->clickLink('Edit');
    $this->assertSession()->statusCodeEquals(200);

    // Add a third message.
    $this->submitForm([], 'Add message');
    $this->assertSession()->fieldExists('messages[2][role]');

    // Add content to the third message.
    $this->submitForm([], 'add_content_2');
    $this->assertSession()->fieldExists('messages[2][content][0][type]');

    // Change title and add the new message content.
    $edit = [
      'title' => 'Updated Test Prompt Title',
      'messages[2][role]' => 'user',
      'messages[2][content][0][type]' => 'text',
      'messages[2][content][0][text]' => 'Additional context',
    ];
    $this->submitForm($edit, 'Save');

    // Verify changes persisted.
    $this->assertSession()->pageTextContains('Updated MCP prompt configuration Test Prompt.');

    // Clear cache and verify via discovery service.
    $this->container->get('cache.default')->deleteAll();
    $updated_prompt = $bridge_service->getMcpPrompt('Test Prompt');

    $this->assertEquals('Updated Test Prompt Title', $updated_prompt['title']);
    $this->assertCount(3, $updated_prompt['messages']);
    $this->assertEquals('Additional context', $updated_prompt['messages'][2]['content'][0]['text']);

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

    $this->drupalGet('/admin/config/services/mcp-server/prompt/add');
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalGet('/admin/config/services/mcp-server/prompt/test_prompt/edit');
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
    $this->assertSession()->pageTextContains('The MCP prompt configuration Test Prompt has been deleted.');

    // Verify gone from list.
    $this->assertSession()->pageTextNotContains('Test Prompt');
    $this->assertSession()->pageTextContains('There are no MCP prompt configurations yet.');

    // Verify gone from discovery.
    $this->container->get('cache.default')->deleteAll();
    $prompts_after_delete = $bridge_service->getEnabledPrompts();
    $this->assertArrayNotHasKey('Test Prompt', $prompts_after_delete);

    $deleted_prompt = $bridge_service->getMcpPrompt('Test Prompt');
    $this->assertNull($deleted_prompt, 'Deleted prompt should not be in discovery service.');
  }

}
