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
 * Default settings pass the strict installer constraint checks.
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
  public function testDefaultSettingsHaveValidTranslationMetadata(): void {
    $this->installConfig(['mcp_server']);
    $config = $this->config('mcp_server.settings');
    // Contrib kernel tests normally validate types but not constraints. Use
    // the same strict checker as the test-site installer, without exclusions.
    $checker = new ConfigSchemaChecker($this->container->get('config.typed'), [], TRUE);
    $checker->onConfigSave(new ConfigCrudEvent($config));
    $this->assertSame('en', $config->get('langcode'));
    $this->assertSame('', $config->get('server_instructions'));
    $schema = $this->container->get('config.typed')->get('mcp_server.settings');
    $this->assertInstanceOf(Mapping::class, $schema);
    $definition = $schema->get('server_instructions')->getDataDefinition();
    $this->assertTrue($definition['translatable']);
  }

}
