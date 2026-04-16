<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_ui\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests MCP Server UI admin forms and prompt CRUD.
 *
 * A single Functional test class with a single test method per the module
 * testing policy; each scenario is implemented as a private helper method.
 *
 * @group mcp_server_ui
 */
#[Group('mcp_server_ui')]
#[RunTestsInSeparateProcesses]
final class McpServerUiTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   *
   * Only simple_oauth is declared here so the initial install completes: the
   * core mcp_server services.yml references simple_oauth services at compile
   * time. mcp_server_ui (which pulls in mcp_server) is installed in a second
   * pass inside setUp() once simple_oauth is already on the kernel.
   */
  protected static $modules = [
    'file',
    'image',
    'options',
    'simple_oauth',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Install the UI submodule in a second pass so the kernel rebuild sees
    // simple_oauth's services, which mcp_server's container hard-references.
    $this->container->get('module_installer')->install(['mcp_server_ui']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Exercises the full admin surface in one browser session.
   *
   * Functional bootstrap is expensive, so each scenario lives in a private
   * helper and shares a single login and site install.
   */
  public function testAdminInterface(): void {
    $user = $this->drupalCreateUser([
      'administer mcp prompt configurations',
      'administer mcp server',
      'access administration pages',
    ]);
    $this->drupalLogin($user);

    $this->helperTestPromptCrud();
    $this->helperTestSettingsForm();
  }

  /**
   * Exercises prompt entity CRUD via the admin list and forms.
   *
   * The add form is AJAX-driven (arguments/messages fieldsets), which
   * BrowserTestBase cannot submit without a JS driver, so the entity is
   * created programmatically. The edit and delete flows still exercise the
   * UI forms end-to-end.
   */
  private function helperTestPromptCrud(): void {
    // Collection page renders and shows empty state.
    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains(
      'There are no MCP prompt configurations yet.'
    );

    // Seed an entity so the edit and delete forms have something to act on.
    $storage = \Drupal::entityTypeManager()
      ->getStorage('mcp_prompt_config');
    $prompt = $storage->create([
      'id' => 'test_prompt',
      'label' => 'Test Prompt',
      'title' => 'Test Title',
      'description' => 'Test description.',
      'status' => TRUE,
      'arguments' => [],
      'messages' => [],
    ]);
    $prompt->save();

    // List builder rows render with the expected columns.
    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->pageTextContains('Test Prompt');
    $this->assertSession()->pageTextContains('Test Title');

    // Edit form is reachable and pre-populates existing values.
    $this->drupalGet(
      '/admin/config/services/mcp-server/prompts/test_prompt/edit'
    );
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldValueEquals('label', 'Test Prompt');
    $this->assertSession()->fieldValueEquals('title', 'Test Title');

    // Submitting the edit form persists the changed value.
    $this->submitForm(['title' => 'Updated Title'], 'Save');
    $storage->resetCache(['test_prompt']);
    $updated = $storage->load('test_prompt');
    $this->assertNotNull($updated);
    $this->assertSame('Updated Title', $updated->getTitle());

    // Delete form renders its confirmation and removes the entity on submit.
    $this->drupalGet(
      '/admin/config/services/mcp-server/prompts/test_prompt/delete'
    );
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([], 'Delete');

    $storage->resetCache(['test_prompt']);
    $this->assertNull($storage->load('test_prompt'));

    // Collection page returns to empty state after deletion.
    $this->drupalGet('/admin/config/services/mcp-server/prompts');
    $this->assertSession()->pageTextContains(
      'There are no MCP prompt configurations yet.'
    );
  }

  /**
   * Exercises the MCP server settings form.
   *
   * Asserts defaults come from the config object, that a submission persists
   * every managed key, and that the reloaded form reflects the new values.
   */
  private function helperTestSettingsForm(): void {
    $this->drupalGet('/admin/config/services/mcp-server/settings');
    $this->assertSession()->statusCodeEquals(200);

    // Defaults from config/install/mcp_server.settings.yml.
    $this->assertSession()->fieldValueEquals(
      'server_name',
      'Drupal MCP Server'
    );
    $this->assertSession()->fieldValueEquals('server_version', '1.0.0');
    $this->assertSession()->fieldValueEquals('pagination_limit', '50');
    $this->assertSession()->fieldValueEquals('session_ttl', '3600');
    $this->assertSession()->fieldValueEquals(
      'pending[poll_interval_ms]',
      '300'
    );
    $this->assertSession()->fieldValueEquals(
      'pending[sampling_timeout]',
      '25'
    );
    $this->assertSession()->fieldValueEquals(
      'pending[elicitation_timeout]',
      '600'
    );

    $this->submitForm([
      'server_name' => 'Custom MCP Server',
      'server_version' => '2.0.0',
      'pagination_limit' => '100',
      'session_ttl' => '7200',
      'pending[poll_interval_ms]' => '500',
      'pending[sampling_timeout]' => '30',
      'pending[elicitation_timeout]' => '900',
    ], 'Save configuration');

    $this->assertSession()->pageTextContains(
      'The configuration options have been saved.'
    );

    // Reload to confirm persistence survives a fresh render.
    $this->drupalGet('/admin/config/services/mcp-server/settings');
    $this->assertSession()->fieldValueEquals(
      'server_name',
      'Custom MCP Server'
    );
    $this->assertSession()->fieldValueEquals('server_version', '2.0.0');
    $this->assertSession()->fieldValueEquals('pagination_limit', '100');
    $this->assertSession()->fieldValueEquals('session_ttl', '7200');
    $this->assertSession()->fieldValueEquals(
      'pending[poll_interval_ms]',
      '500'
    );
    $this->assertSession()->fieldValueEquals(
      'pending[sampling_timeout]',
      '30'
    );
    $this->assertSession()->fieldValueEquals(
      'pending[elicitation_timeout]',
      '900'
    );

    // The form's unique value: it writes to mcp_server.settings. Verify the
    // typed casts in submitForm() (string vs int) reached the config object.
    $config = \Drupal::config('mcp_server.settings');
    $this->assertSame('Custom MCP Server', $config->get('server_name'));
    $this->assertSame('2.0.0', $config->get('server_version'));
    $this->assertSame(100, $config->get('pagination_limit'));
    $this->assertSame(7200, $config->get('session_ttl'));
    $this->assertSame(500, $config->get('pending.poll_interval_ms'));
    $this->assertSame(30, $config->get('pending.sampling_timeout'));
    $this->assertSame(900, $config->get('pending.elicitation_timeout'));
  }

}
