<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;

/**
 * Tests OAuth scope discovery service.
 *
 * @group mcp_server
 */
final class OAuthScopeDiscoveryServiceTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'tool',
  ];

  /**
   * The scope discovery service.
   *
   * @var \Drupal\mcp_server\Service\OAuthScopeDiscoveryService
   */
  protected $scopeDiscovery;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('mcp_tool_config');
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);

    $this->scopeDiscovery = $this->container->get('mcp_server.oauth_scope_discovery');
  }

  /**
   * Tests empty scopes when no configs exist.
   */
  public function testEmptyScopes(): void {
    $scopes = $this->scopeDiscovery->getScopesSupported();
    $this->assertSame([], $scopes);
  }

  /**
   * Tests scope aggregation from multiple tools.
   */
  public function testScopeAggregation(): void {
    // Create first tool config.
    McpToolConfig::create([
      'id' => 'tool1',
      'tool_id' => 'tool1',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['content:read', 'content:write'],
    ])->save();

    // Create second tool config.
    McpToolConfig::create([
      'id' => 'tool2',
      'tool_id' => 'tool2',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['widget:delete', 'content:read'],
    ])->save();

    $scopes = $this->scopeDiscovery->getScopesSupported();

    // Should be deduplicated and sorted.
    $expected = ['content:read', 'content:write', 'widget:delete'];
    $this->assertSame($expected, $scopes);
  }

  /**
   * Tests disabled tools are ignored.
   */
  public function testDisabledToolsIgnored(): void {
    // Enabled tool.
    McpToolConfig::create([
      'id' => 'enabled',
      'tool_id' => 'enabled',
      'status' => TRUE,
      'scopes' => ['enabled:scope'],
    ])->save();

    // Disabled tool.
    McpToolConfig::create([
      'id' => 'disabled',
      'tool_id' => 'disabled',
      'status' => FALSE,
      'scopes' => ['disabled:scope'],
    ])->save();

    $scopes = $this->scopeDiscovery->getScopesSupported();

    $this->assertContains('enabled:scope', $scopes);
    $this->assertNotContains('disabled:scope', $scopes);
  }

  /**
   * Tests cache invalidation on config save.
   */
  public function testCacheInvalidation(): void {
    // First call - populates cache.
    $scopes1 = $this->scopeDiscovery->getScopesSupported();
    $this->assertSame([], $scopes1);

    // Create new config.
    McpToolConfig::create([
      'id' => 'new_tool',
      'tool_id' => 'new_tool',
      'status' => TRUE,
      'scopes' => ['new:scope'],
    ])->save();

    // Second call - should reflect new config (cache invalidated).
    $scopes2 = $this->scopeDiscovery->getScopesSupported();
    $this->assertContains('new:scope', $scopes2);
  }

  /**
   * Tests cache invalidation on config delete.
   */
  public function testCacheInvalidationOnDelete(): void {
    $config = McpToolConfig::create([
      'id' => 'delete_me',
      'tool_id' => 'delete_me',
      'status' => TRUE,
      'scopes' => ['delete:scope'],
    ]);
    $config->save();

    // Verify scope exists.
    $scopes1 = $this->scopeDiscovery->getScopesSupported();
    $this->assertContains('delete:scope', $scopes1);

    // Delete config.
    $config->delete();

    // Verify scope removed.
    $scopes2 = $this->scopeDiscovery->getScopesSupported();
    $this->assertNotContains('delete:scope', $scopes2);
  }

  /**
   * Tests empty scopes array handled correctly.
   */
  public function testEmptyScopesArray(): void {
    McpToolConfig::create([
      'id' => 'no_scopes',
      'tool_id' => 'no_scopes',
      'status' => TRUE,
      'scopes' => [],
    ])->save();

    $scopes = $this->scopeDiscovery->getScopesSupported();
    $this->assertSame([], $scopes);
  }

}
