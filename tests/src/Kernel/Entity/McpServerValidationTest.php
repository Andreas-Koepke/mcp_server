<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Entity;

use Drupal\KernelTests\Core\Config\ConfigEntityValidationTestBase;
use Drupal\mcp_server\Entity\McpServer;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests validation of mcp_server entities.
 *
 * The module ships no admin form, so programmatic and deployed config is
 * the only write path; the FullyValidatable opt-in and this test are what
 * make the schema constraints enforceable at all.
 *
 * @group mcp_server
 * @group Validation
 */
#[Group('mcp_server')]
#[Group('Validation')]
#[RunTestsInSeparateProcesses]
final class McpServerValidationTest extends ConfigEntityValidationTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected static array $propertiesWithOptionalValues = [
    'server_instructions',
    'tools',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->entity = McpServer::create([
      'id' => 'test',
      'label' => 'Test',
    ]);
    $this->entity->save();
  }

}
