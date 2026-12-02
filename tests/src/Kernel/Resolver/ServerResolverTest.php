<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Resolver;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Resolver\ChainServerResolver;
use Drupal\mcp_server\Resolver\DefaultServerResolver;
use Drupal\mcp_server_test\Resolver\TestServerResolver;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests which server the base path answers with.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(ChainServerResolver::class)]
#[CoversClass(DefaultServerResolver::class)]
#[RunTestsInSeparateProcesses]
final class ServerResolverTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server', 'mcp_server_test'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server', 'mcp_server_test']);
    $this->setUpCurrentUser([], ['access mcp server']);
    McpServer::create(['id' => 'echo_only', 'label' => 'Echo', 'tools' => ['test_echo']])->save();
  }

  /**
   * The chain falls through to the default, and a higher resolver overrides.
   */
  public function testResolution(): void {
    $chain = $this->container->get('mcp_server.server_resolver');

    $this->assertSame('default', $chain->resolve()->id());
    $this->assertContains('test_echo', $this->listToolNames('/mcp'));

    $this->config('mcp_server.settings')->set('default_server', 'echo_only')->save();
    $this->assertSame('echo_only', $chain->resolve()->id());
    $this->assertSame(['test_echo'], $this->listToolNames('/mcp'));

    $this->container->get('state')->set(TestServerResolver::STATE_KEY, 'default');
    $this->assertSame('default', $chain->resolve()->id());
    $this->assertContains('test_no_input', $this->listToolNames('/mcp'));

    // A higher resolver naming a disabled server is skipped, not honored.
    McpServer::load('default')->disable()->save();
    $this->assertSame('echo_only', $chain->resolve()->id());

    $this->container->get('state')->delete(TestServerResolver::STATE_KEY);
    McpServer::load('echo_only')->disable()->save();
    $this->assertNull($chain->resolve());
    $this->assertSame(404, $this->postJsonRpc('/mcp', 'tools/list')->getStatusCode());
  }

}
