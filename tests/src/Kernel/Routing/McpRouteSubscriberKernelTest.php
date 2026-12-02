<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Routing;

use Drupal\Core\DependencyInjection\ServiceModifierInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Routing\McpRouteSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Routing\Route;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Tests that MCP route subscriber applies base path correctly.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpRouteSubscriberKernelTest extends KernelTestBase implements ServiceModifierInterface {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'mcp_server'];

  /**
   * Base path override injected into the container parameter.
   */
  private string $basePathOverride = '';

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($this->basePathOverride !== '') {
      $container->setParameter('mcp_server.base_path', $this->basePathOverride);
    }
  }

  /**
   * Tests default MCP path is applied when no override is set.
   */
  public function testDefaultPathApplied(): void {
    $this->assertSame('/mcp', $this->rebuildAndGetMcpRoute()->getPath());
    $this->assertSame('/mcp/{mcp_server}', $this->getRoute(McpRouteSubscriber::ROUTE_SERVER)->getPath());
  }

  /**
   * Tests custom base path is applied when container parameter is overridden.
   */
  public function testCustomPathApplied(): void {
    $this->basePathOverride = '/custom-mcp';
    $this->container->get('kernel')->rebuildContainer();
    $this->assertSame('/custom-mcp', $this->rebuildAndGetMcpRoute()->getPath());
    $this->assertSame('/custom-mcp/{mcp_server}', $this->getRoute(McpRouteSubscriber::ROUTE_SERVER)->getPath());
  }

  /**
   * Rebuilds the router and returns the mcp_server.handle route.
   */
  private function rebuildAndGetMcpRoute(): Route {
    $this->container->get('router.builder')->rebuild();
    return $this->getRoute(McpRouteSubscriber::ROUTE_BASE);
  }

  /**
   * Loads a route from the already-built router.
   */
  private function getRoute(string $name): Route {
    return $this->container->get('router.route_provider')->getRouteByName($name);
  }

}
