<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Update;

use Drupal\Component\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests mcp_server_post_update_create_default_server().
 *
 * Runs the function directly against the two shapes it meets in the wild: a
 * site updated from before servers were config entities, and a site that
 * already has the default server.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class CreateDefaultServerPostUpdateTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get('module_handler')->loadInclude('mcp_server', 'php', 'mcp_server.post_update');
  }

  /**
   * A pre-entity site gets a default server built from its settings.
   */
  public function testMovesSettingsOntoDefaultServer(): void {
    $this->seedPreEntitySettings([
      'server_name' => 'Custom name',
      'server_version' => '2.3.4',
      'server_instructions' => 'Be brief.',
      'pagination_limit' => 25,
      'pending' => [
        'poll_interval_ms' => 300,
        'sampling_timeout' => 25,
        'elicitation_timeout' => 600,
      ],
    ]);

    mcp_server_post_update_create_default_server();

    $server = McpServer::load('default');
    $this->assertInstanceOf(McpServer::class, $server);
    $this->assertSame('Custom name', $server->label());
    $this->assertSame('2.3.4', $server->getServerVersion());
    $this->assertSame('Be brief.', $server->getServerInstructions());
    $this->assertSame(25, $server->getPaginationLimit());
    $this->assertNull($server->getTools());
    $this->assertTrue($server->status());
    $this->assertSame(['default_server' => 'default'], $this->config('mcp_server.settings')->get());
  }

  /**
   * The shipped defaults become the same entity a fresh install gets.
   */
  public function testShippedDefaultsMatchFreshInstall(): void {
    $this->seedPreEntitySettings([
      'server_name' => 'Drupal MCP Server',
      'server_version' => '1.0.0',
      'server_instructions' => '',
      'pagination_limit' => 50,
    ]);

    mcp_server_post_update_create_default_server();

    $this->assertEquals(
      $this->readInstallConfig('mcp_server.server.default'),
      $this->exportedWithoutUuid(McpServer::load('default')),
    );
  }

  /**
   * Empty legacy settings become the shipped defaults.
   */
  public function testEmptyLegacySettingsUseDefaults(): void {
    $this->seedPreEntitySettings([
      'server_name' => '',
      'server_version' => '',
      'server_instructions' => '',
      'pagination_limit' => 0,
    ]);

    mcp_server_post_update_create_default_server();

    $server = McpServer::load('default');
    $this->assertSame('Drupal MCP Server', $server->label());
    $this->assertSame('1.0.0', $server->getServerVersion());
    $this->assertSame(50, $server->getPaginationLimit());
  }

  /**
   * Missing entity metadata falls back to the shipped defaults.
   */
  public function testMissingServerMetadataUsesDefaults(): void {
    $server = McpServer::create([
      'id' => 'missing',
      'label' => 'Missing',
      'server_version' => NULL,
      'pagination_limit' => NULL,
    ]);

    $this->assertSame('1.0.0', $server->getServerVersion());
    $this->assertSame(50, $server->getPaginationLimit());
  }

  /**
   * A site that already has the default server keeps it untouched.
   */
  public function testKeepsExistingDefaultServer(): void {
    $this->installConfig(['mcp_server']);
    McpServer::load('default')->set('label', 'Kept')->set('tools', ['a'])->save();
    $this->seedPreEntitySettings(['default_server' => 'default', 'pending' => ['poll_interval_ms' => 1]]);

    mcp_server_post_update_create_default_server();

    $server = McpServer::load('default');
    $this->assertSame('Kept', $server->label());
    $this->assertSame(['a'], $server->getTools());
    $this->assertSame(['default_server' => 'default'], $this->config('mcp_server.settings')->get());
  }

  /**
   * Writes settings in a shape the current schema no longer declares.
   *
   * Goes through the storage, not Config::save(), because the schema checker
   * would reject the old keys and an updated site has them in active storage
   * regardless.
   *
   * @param array<string, mixed> $data
   *   The settings to write.
   */
  private function seedPreEntitySettings(array $data): void {
    $this->container->get('config.storage')->write('mcp_server.settings', $data);
    $this->container->get('config.factory')->reset('mcp_server.settings');
  }

  /**
   * Reads a file from the module's config/install directory.
   *
   * @return array<string, mixed>
   *   The decoded config.
   */
  private function readInstallConfig(string $name): array {
    $path = $this->container->get('extension.list.module')->getPath('mcp_server');
    return Yaml::decode(file_get_contents("$path/config/install/$name.yml"));
  }

  /**
   * Exports an entity the way config/install stores it.
   *
   * @return array<string, mixed>
   *   The entity's config record without the site-specific UUID.
   */
  private function exportedWithoutUuid(McpServer $server): array {
    $data = $server->toArray();
    unset($data['uuid']);
    return $data;
  }

}
