<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use Mcp\Capability\Tool\NameValidator;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Confirms bridge-derived tool plugin IDs are valid MCP names.
 *
 * The existing McpToolConfigDeriverTest already proves the bridge deriver
 * emits a "tool_api.<id>" key. This test adds the orthogonal contract: every
 * derivative key produced by mcp_server's plugin discovery passes the SDK's
 * NameValidator (the same validator the SDK uses to reject malformed names
 * over the MCP wire). It guards the round-trip from plugin manager to MCP
 * spec, which is what motivates the dot-separator override in the first place.
 *
 * @group mcp_server_tool_bridge
 */
#[Group('mcp_server_tool_bridge')]
#[RunTestsInSeparateProcesses]
final class DerivativeSeparatorTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_test',
    'tool',
    'user',
    'system',
  ];

  /**
   * Bridge-derived plugin IDs must satisfy the MCP NameValidator regex.
   */
  public function testDerivativeKeysAreValidMcpNames(): void {
    McpToolConfig::create([
      'id' => 'derive_me',
      'mcp_tool_name' => 'Derive Me',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ])->save();

    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    assert($manager instanceof ToolPluginManager);
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $derivative_keys = array_filter(
      array_keys($definitions),
      static fn (string $key): bool => str_contains($key, '.'),
    );
    self::assertNotEmpty(
      $derivative_keys,
      'Bridge deriver produced at least one dot-separated derivative key.',
    );

    $validator = new NameValidator();
    foreach ($derivative_keys as $key) {
      self::assertTrue(
        $validator->isValid($key),
        sprintf('Derivative key "%s" must satisfy MCP NameValidator', $key),
      );
    }
  }

}
