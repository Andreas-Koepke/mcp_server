<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Entity;

use Drupal\Core\Entity\EntityMalformedException;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for McpServer entity invariants and path upcasting.
 */
#[Group('mcp_server')]
#[CoversClass(McpServer::class)]
#[RunTestsInSeparateProcesses]
final class McpServerEntityTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['mcp_server']);
  }

  /**
   * The module ships an enabled default server claiming the base path.
   */
  public function testInstalledDefaultServer(): void {
    $default = McpServer::loadDefault();
    $this->assertNotNull($default);
    $this->assertSame('default', $default->id());
    $this->assertTrue($default->isDefaultServer());
    $this->assertSame('default', $default->getPath());
    $this->assertTrue($default->status());
  }

  /**
   * The default server is the entity named in mcp_server.settings.
   */
  public function testDefaultServerSetting(): void {
    $second = $this->createServer('second', ['path' => 'second']);
    $this->assertFalse($second->isDefaultServer());

    $this->container->get('config.factory')
      ->getEditable('mcp_server.settings')
      ->set('default_server', 'second')
      ->save();

    $this->assertTrue($second->isDefaultServer());
    $this->assertSame('second', McpServer::loadDefault()?->id());
    $previous = McpServer::load('default');
    $this->assertNotNull($previous);
    $this->assertFalse($previous->isDefaultServer());

    // A default pointing at a disabled or missing server leaves the base
    // path unclaimed.
    $second->setStatus(FALSE)->save();
    $this->assertNull(McpServer::loadDefault());
  }

  /**
   * A server without a path is rejected.
   */
  public function testMissingPathRejected(): void {
    $this->expectException(EntityMalformedException::class);
    $this->createServer('no_path', ['path' => NULL]);
  }

  /**
   * A path with invalid characters is rejected.
   */
  public function testInvalidPathRejected(): void {
    $this->expectException(EntityMalformedException::class);
    $this->createServer('bad_path', ['path' => 'Has Spaces/And/Slashes']);
  }

  /**
   * A path already claimed by another server is rejected.
   */
  public function testDuplicatePathRejected(): void {
    $this->createServer('first', ['path' => 'shared']);
    $this->expectException(EntityMalformedException::class);
    $this->createServer('dupe', ['path' => 'shared']);
  }

  /**
   * Paths are normalized: surrounding slashes and whitespace are trimmed.
   */
  public function testPathNormalization(): void {
    $server = $this->createServer('trimmed', ['path' => '/editorial/']);
    $this->assertSame('editorial', $server->getPath());
  }

  /**
   * The param converter upcasts enabled servers by path and 404s the rest.
   */
  public function testPathParamConverter(): void {
    $converter = $this->container->get('mcp_server.param_converter.server_path');
    $definition = ['type' => 'mcp_server_path'];

    $enabled = $this->createServer('enabled_server', ['path' => 'editorial']);
    $this->createServer('disabled_server', [
      'path' => 'hidden',
      'status' => FALSE,
    ]);

    $converted = $converter->convert('editorial', $definition, 'mcp_server', []);
    $this->assertInstanceOf(McpServer::class, $converted);
    $this->assertSame($enabled->id(), $converted->id());

    $this->assertNull($converter->convert('hidden', $definition, 'mcp_server', []));
    $this->assertNull($converter->convert('unknown', $definition, 'mcp_server', []));
    $this->assertNull($converter->convert('', $definition, 'mcp_server', []));

    // The default server's path is dormant: it only answers at the base
    // path while it holds the default role.
    $this->assertNull($converter->convert('default', $definition, 'mcp_server', []));
    $this->container->get('config.factory')
      ->getEditable('mcp_server.settings')
      ->set('default_server', 'enabled_server')
      ->save();
    $former_default = $converter->convert('default', $definition, 'mcp_server', []);
    $this->assertInstanceOf(McpServer::class, $former_default);
    $this->assertSame('default', $former_default->id());
    $this->assertNull($converter->convert('editorial', $definition, 'mcp_server', []));
  }

  /**
   * Tool helpers: adding defaults to enabled, replaces, and removes.
   */
  public function testToolManagement(): void {
    $server = $this->createServer('with_tools', ['path' => 'with-tools']);
    $this->assertSame([], $server->getTools());
    $this->assertFalse($server->hasTool('test_echo'));
    $this->assertNull($server->getToolConfiguration('test_echo'));

    $server->addTool('test_echo')->save();
    $this->assertTrue($server->hasTool('test_echo'));
    $this->assertSame(['enabled' => TRUE], $server->getToolConfiguration('test_echo'));

    // Re-adding replaces the stored configuration instead of duplicating.
    $server->addTool('test_echo', ['enabled' => FALSE])->save();
    $this->assertCount(1, $server->getTools());
    $this->assertSame(['enabled' => FALSE], $server->getToolConfiguration('test_echo'));

    $server->removeTool('test_echo')->save();
    $this->assertFalse($server->hasTool('test_echo'));
    $this->assertSame([], $server->getTools());
  }

  /**
   * Creates and saves an MCP server entity with sane defaults.
   *
   * @param string $id
   *   The entity ID.
   * @param array<string, mixed> $values
   *   Overrides for the entity values.
   */
  private function createServer(string $id, array $values = []): McpServer {
    $server = $this->container->get('entity_type.manager')
      ->getStorage('mcp_server')
      ->create($values + [
        'id' => $id,
        'label' => ucfirst($id),
        'server_version' => '1.0.0',
        'pagination_limit' => 50,
        'status' => TRUE,
      ]);
    assert($server instanceof McpServer);
    $server->save();
    return $server;
  }

}
