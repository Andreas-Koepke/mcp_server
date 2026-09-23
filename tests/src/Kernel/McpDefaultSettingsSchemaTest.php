<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\Development\ConfigSchemaChecker;
use Drupal\Core\Config\Schema\Mapping;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Default configuration passes the strict installer constraint checks.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpDefaultSettingsSchemaTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
  ];

  /**
   * The installer validates constraints that contrib kernel defaults omit.
   */
  public function testDefaultConfigHasValidTranslationMetadata(): void {
    $this->installConfig(['mcp_server']);
    // Contrib kernel tests normally validate types but not constraints. Use
    // the same strict checker as the test-site installer, without exclusions.
    $checker = new ConfigSchemaChecker($this->container->get('config.typed'), [], TRUE);
    foreach (['mcp_server.settings', 'mcp_server.server.default'] as $name) {
      $config = $this->config($name);
      $checker->onConfigSave(new ConfigCrudEvent($config));
      $this->assertSame('en', $config->get('langcode'), $name);
    }
    $schema = $this->container->get('config.typed')->get('mcp_server.server.default');
    $this->assertInstanceOf(Mapping::class, $schema);
    $definition = $schema->get('server_instructions')->getDataDefinition();
    $this->assertTrue($definition['translatable']);
  }

}
