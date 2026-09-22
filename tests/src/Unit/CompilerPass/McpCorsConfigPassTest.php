<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\CompilerPass;

use Drupal\mcp_server\CompilerPass\McpCorsConfigPass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Tests McpCorsConfigPass compiler pass.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\CompilerPass\McpCorsConfigPass
 */
#[Group('mcp_server')]
#[CoversClass(McpCorsConfigPass::class)]
final class McpCorsConfigPassTest extends TestCase {

  /**
   * Compiler pass is a no-op when cors.config is absent.
   */
  public function testNoOpWhenCorsConfigAbsent(): void {
    $container = new ContainerBuilder();
    (new McpCorsConfigPass())->process($container);
    $this->assertFalse($container->hasParameter('cors.config'));
  }

  /**
   * All MCP-required methods and headers are merged into an existing config.
   */
  public function testMergesMethodsAndHeaders(): void {
    $container = new ContainerBuilder();
    $container->setParameter('cors.config', [
      'allowedMethods' => ['GET'],
      'allowedHeaders' => ['authorization'],
    ]);

    (new McpCorsConfigPass())->process($container);

    $config = $container->getParameter('cors.config');

    foreach (['GET', 'POST', 'DELETE', 'OPTIONS'] as $method) {
      $this->assertContains($method, $config['allowedMethods']);
    }

    foreach (['content-type', 'mcp-protocol-version', 'mcp-session-id'] as $header) {
      $this->assertContains($header, $config['allowedHeaders']);
    }

    $this->assertContains('authorization', $config['allowedHeaders']);
    $this->assertSame(array_unique($config['allowedMethods']), $config['allowedMethods']);
  }

}
