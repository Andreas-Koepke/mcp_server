<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Mcp\Capability\RegistryInterface;
use Mcp\Server;
use Mcp\Server\Handler\Request\ListToolsHandler;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a server exposes exactly the tools added to its entity.
 *
 * Covers the module's explicit tool selection: no implicit registration of
 * discovered plugins, per-server isolation, the stored enabled flag, and
 * graceful skipping of unknown plugin IDs.
 *
 * Reflects into the built Mcp\Server because the SDK exposes no public
 * accessor for the tool registry, mirroring
 * ResourceProviderRegistrationTest.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpServerToolSelectionTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'mcp_server_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['mcp_server']);
  }

  /**
   * Exercises the explicit per-server tool selection branches.
   */
  public function testToolSelection(): void {
    $default = McpServer::load('default');
    $this->assertNotNull($default);

    // Discovered plugins are not exposed until added to the entity.
    $this->assertSame([], $this->registeredToolNames($default));

    // Added tools register with their wire name.
    $default->addTool('test_echo')->save();
    $this->assertSame(['test_echo'], $this->registeredToolNames($default));

    // A tool stored as disabled stays on the entity but is not exposed.
    $default->addTool('test_no_input', ['enabled' => FALSE])->save();
    $this->assertSame(['test_echo'], $this->registeredToolNames($default));

    // Unknown plugin IDs are skipped without aborting the build.
    $default->addTool('nonexistent_plugin')->save();
    $this->assertSame(['test_echo'], $this->registeredToolNames($default));

    // Selection is per server: another entity has its own list.
    $second = $this->container->get('entity_type.manager')
      ->getStorage('mcp_server')
      ->create([
        'id' => 'second',
        'label' => 'Second',
        'path' => 'second',
        'server_version' => '1.0.0',
        'pagination_limit' => 50,
        'status' => TRUE,
      ]);
    $this->assertInstanceOf(McpServer::class, $second);
    $second->addTool('test_no_input')->save();
    $this->assertSame(['test_no_input'], $this->registeredToolNames($second));
    $this->assertSame(
      ['test_echo'],
      $this->registeredToolNames($default),
      'Adding a tool to one server does not affect another.',
    );

    // Per-server configuration can override the advertised wire name and
    // description without touching the plugin.
    $default->addTool('test_echo', [
      'name' => 'echo',
      'description' => 'Overridden for AI context.',
    ])->save();
    $this->assertSame(['echo'], $this->registeredToolNames($default));
    $tools = $this->registeredTools($default);
    $this->assertSame('Overridden for AI context.', $tools['echo']->description);

    // Removing a tool removes it from the wire.
    $default->removeTool('test_echo')->save();
    $this->assertSame([], $this->registeredToolNames($default));
  }

  /**
   * Builds the given server entity and returns its registered tool names.
   *
   * @return string[]
   *   The tool wire names, sorted.
   */
  private function registeredToolNames(McpServer $server): array {
    $names = array_keys($this->registeredTools($server));
    sort($names);
    return $names;
  }

  /**
   * Builds the server entity and returns its registered SDK Tool schemas.
   *
   * @return array<string, \Mcp\Schema\Tool>
   *   The Tool schema objects keyed by wire name.
   */
  private function registeredTools(McpServer $server): array {
    $built = $this->container->get('mcp_server.server.factory')
      ->create($server);
    $page = $this->extractRegistry($built)->getTools();
    $tools = [];
    foreach ($page->references as $tool) {
      $tools[$tool->name] = $tool;
    }
    return $tools;
  }

  /**
   * Reflects into the built server to recover the SDK tool registry.
   */
  private function extractRegistry(Server $server): RegistryInterface {
    $protocol = (new \ReflectionProperty($server, 'protocol'))
      ->getValue($server);
    $handlers = (new \ReflectionProperty($protocol, 'requestHandlers'))
      ->getValue($protocol);

    foreach ($handlers as $handler) {
      if ($handler instanceof ListToolsHandler) {
        return (new \ReflectionProperty($handler, 'registry'))
          ->getValue($handler);
      }
    }
    $this->fail('ListToolsHandler not found in server protocol.');
  }

}
