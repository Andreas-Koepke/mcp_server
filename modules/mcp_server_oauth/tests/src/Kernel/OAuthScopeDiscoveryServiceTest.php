<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_oauth\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_oauth\Service\OAuthScopeDiscoveryService;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests OAuth scope aggregation from McpToolConfig third-party settings.
 *
 * The discovery service is the submodule's contribution: it reads the
 * `mcp_server_oauth.scopes` third-party setting off every enabled tool
 * config and returns a deduplicated, sorted list. Framework behavior
 * (config entity load, third-party storage) is out of scope.
 *
 * @group mcp_server_oauth
 */
#[Group('mcp_server_oauth')]
#[RunTestsInSeparateProcesses]
final class OAuthScopeDiscoveryServiceTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   *
   * Simple OAuth plus its dependencies (consumers, serialization, file,
   * image, options) are pulled in because the submodule's services.yml
   * wires OAuth resource-server factories at compile time. Without them
   * the container fails to build.
   */
  protected static $modules = [
    'file',
    'image',
    'options',
    'serialization',
    'consumers',
    'simple_oauth',
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_oauth',
    'tool',
    'user',
    'system',
  ];

  /**
   * Exercises the discovery service aggregation contract end-to-end.
   */
  public function testScopeDiscovery(): void {
    /** @var \Drupal\mcp_server_oauth\Service\OAuthScopeDiscoveryService $service */
    $service = $this->container->get('mcp_server_oauth.scope_discovery');

    $this->assertEmptyWhenNoConfigs($service);
    $this->assertAggregatesAndDeduplicatesSortedScopes($service);
    $this->assertIgnoresDisabledConfigs($service);
  }

  /**
   * With no config entities saved the service returns an empty array.
   */
  private function assertEmptyWhenNoConfigs(
    OAuthScopeDiscoveryService $service,
  ): void {
    $this->assertSame([], $service->getScopesSupported());
  }

  /**
   * Scopes from multiple enabled tools are merged, deduped, and sorted.
   */
  private function assertAggregatesAndDeduplicatesSortedScopes(
    OAuthScopeDiscoveryService $service,
  ): void {
    $tool_a = McpToolConfig::create([
      'id' => 'tool_a',
      'mcp_tool_name' => 'Tool A',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ]);
    $tool_a->setThirdPartySetting('mcp_server_oauth', 'authentication_mode', 'required');
    $tool_a->setThirdPartySetting(
      'mcp_server_oauth',
      'scopes',
      ['content:write', 'content:read'],
    );
    $tool_a->save();

    // Intentional overlap with tool_a on `content:read` to exercise dedup.
    $tool_b = McpToolConfig::create([
      'id' => 'tool_b',
      'mcp_tool_name' => 'Tool B',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ]);
    $tool_b->setThirdPartySetting('mcp_server_oauth', 'authentication_mode', 'required');
    $tool_b->setThirdPartySetting(
      'mcp_server_oauth',
      'scopes',
      ['widget:delete', 'content:read'],
    );
    $tool_b->save();

    $this->assertSame(
      ['content:read', 'content:write', 'widget:delete'],
      $service->getScopesSupported(),
    );
  }

  /**
   * Disabled configs do not contribute scopes to the supported list.
   */
  private function assertIgnoresDisabledConfigs(
    OAuthScopeDiscoveryService $service,
  ): void {
    $dormant = McpToolConfig::create([
      'id' => 'tool_dormant',
      'mcp_tool_name' => 'Dormant',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => FALSE,
    ]);
    $dormant->setThirdPartySetting('mcp_server_oauth', 'authentication_mode', 'required');
    $dormant->setThirdPartySetting(
      'mcp_server_oauth',
      'scopes',
      ['dormant:scope'],
    );
    $dormant->save();

    $scopes = $service->getScopesSupported();
    $this->assertNotContains('dormant:scope', $scopes);
  }

}
