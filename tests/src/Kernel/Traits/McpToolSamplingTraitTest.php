<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Traits;

use Drupal\KernelTests\KernelTestBase;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Enum\Role;
use Mcp\Schema\Result\CreateSamplingMessageResult;
use Mcp\Server\ClientGateway;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests McpToolSamplingTrait through a core tool's execution path.
 *
 * The trait is public API for tool plugins that implement
 * ClientGatewayAwareInterface. SamplingEchoTool wires it into the core Tool
 * plugin execution path so the delegation to ClientGateway::sample() is
 * covered here, independent of the drupal/tool bridge.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpToolSamplingTraitTest extends KernelTestBase {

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
   * The trait forwards the prompt to the injected ClientGateway and returns it.
   */
  public function testSamplingDelegatesToClientGateway(): void {
    $tool = $this->container
      ->get('plugin.manager.mcp_server.tool')
      ->createInstance('test_sampling');

    $expected = new CreateSamplingMessageResult(
      Role::Assistant,
      new TextContent('sampled reply'),
      'test-model',
      'endTurn',
    );

    $gateway = $this->createMock(ClientGateway::class);
    $gateway->expects($this->once())
      ->method('sample')
      ->with('Say hi', 500, 120, [])
      ->willReturn($expected);

    $result = $tool->execute(['prompt' => 'Say hi'], $gateway);

    $this->assertSame('sampled reply', $result['data']['response']);
  }

}
