<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server_instructions_test\Hook\TestInstructionsHooks;
use Mcp\Server;
use Mcp\Server\Handler\Request\InitializeHandler;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that server instructions reach the SDK initialize configuration.
 *
 * Covers the module's own logic: reading the default server entity's
 * server_instructions property, normalizing empty or whitespace-only values
 * to NULL (so the field is omitted), and letting
 * hook_mcp_server_instructions_alter() refine the value.
 * The SDK's serialization of that value into the handshake is the framework's
 * concern and is not asserted here.
 *
 * Reflects into the built Mcp\Server because the SDK exposes no public accessor
 * for the configured InitializeHandler.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpServerInstructionsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'mcp_server_instructions_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['mcp_server']);
    TestInstructionsHooks::$enabled = FALSE;
    TestInstructionsHooks::$value = NULL;
    TestInstructionsHooks::$lastServer = NULL;
  }

  /**
   * Exercises the config, normalization, and alter-hook branches.
   */
  public function testServerInstructions(): void {
    $this->assertEmptyConfigOmitsInstructions();
    $this->assertConfiguredValuePassesThrough();
    $this->assertWhitespaceOnlyOmitted();
    $this->assertAlterHookOverridesConfiguredValue();
    $this->assertAlterHookSeedsWhenUnset();
    $this->assertAlterHookEmptyResultOmits();
    $this->assertMissingDefaultServerRejected();
  }

  /**
   * The empty default setting yields no instructions.
   */
  private function assertEmptyConfigOmitsInstructions(): void {
    $this->assertNull($this->builtInstructions());
  }

  /**
   * A configured value passes through unchanged.
   */
  private function assertConfiguredValuePassesThrough(): void {
    $this->setConfiguredInstructions('Consult the MCP server before writing code.');
    $this->assertSame(
      'Consult the MCP server before writing code.',
      $this->builtInstructions(),
    );
    // The alter hook receives the server entity as context.
    $this->assertInstanceOf(McpServer::class, TestInstructionsHooks::$lastServer);
    $this->assertSame('default', TestInstructionsHooks::$lastServer->id());
  }

  /**
   * A whitespace-only value is normalized away.
   */
  private function assertWhitespaceOnlyOmitted(): void {
    $this->setConfiguredInstructions("  \n\t ");
    $this->assertNull($this->builtInstructions());
  }

  /**
   * The alter hook overrides a configured value.
   */
  private function assertAlterHookOverridesConfiguredValue(): void {
    $this->setConfiguredInstructions('Base value.');
    TestInstructionsHooks::$enabled = TRUE;
    TestInstructionsHooks::$value = 'Refined by alter hook.';
    $this->assertSame('Refined by alter hook.', $this->builtInstructions());
    TestInstructionsHooks::$enabled = FALSE;
  }

  /**
   * The alter hook seeds a value when none is configured.
   */
  private function assertAlterHookSeedsWhenUnset(): void {
    $this->setConfiguredInstructions('');
    TestInstructionsHooks::$enabled = TRUE;
    TestInstructionsHooks::$value = 'Seeded by alter hook.';
    $this->assertSame('Seeded by alter hook.', $this->builtInstructions());
    TestInstructionsHooks::$enabled = FALSE;
  }

  /**
   * An alter hook that clears the value also omits the field.
   */
  private function assertAlterHookEmptyResultOmits(): void {
    $this->setConfiguredInstructions('Base value.');
    TestInstructionsHooks::$enabled = TRUE;
    TestInstructionsHooks::$value = '';
    $this->assertNull($this->builtInstructions());
    TestInstructionsHooks::$enabled = FALSE;
  }

  /**
   * Building a server without an enabled default entity is rejected.
   */
  private function assertMissingDefaultServerRejected(): void {
    McpServer::load('default')?->delete();
    $this->expectException(\RuntimeException::class);
    $this->builtInstructions();
  }

  /**
   * Writes the server_instructions property of the default server entity.
   */
  private function setConfiguredInstructions(?string $value): void {
    $server = McpServer::load('default');
    $this->assertNotNull($server);
    $server->set('server_instructions', $value)->save();
  }

  /**
   * Builds a fresh server and returns its configured instructions.
   */
  private function builtInstructions(): ?string {
    $server = $this->container->get('mcp_server.server.factory')->create();
    return $this->extractInstructions($server);
  }

  /**
   * Reflects into the built server to recover the initialize instructions.
   */
  private function extractInstructions(Server $server): ?string {
    $protocol = (new \ReflectionProperty($server, 'protocol'))
      ->getValue($server);
    $handlers = (new \ReflectionProperty($protocol, 'requestHandlers'))
      ->getValue($protocol);

    foreach ($handlers as $handler) {
      if ($handler instanceof InitializeHandler) {
        return $handler->configuration?->instructions;
      }
    }
    $this->fail('InitializeHandler not found in server protocol.');
  }

}
