<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Event;

use Drupal\Core\Session\AccountInterface;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Event\McpOperationDescriptor;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\mcp_server\Event\McpAuthorizeCallEvent
 * @group mcp_server
 */
final class McpAuthorizeCallEventTest extends UnitTestCase {

  /**
   * Tests the authorization event deny lifecycle.
   */
  public function testDenyLifecycle(): void {
    $descriptor = new McpOperationDescriptor(
      type: McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
      name: 'test_tool',
      pluginId: 'test_plugin',
    );
    $account = $this->createMock(AccountInterface::class);
    $event = new McpAuthorizeCallEvent($descriptor, $account);

    // Fresh event is not denied.
    $this->assertFalse($event->isDenied());
    $this->assertSame('', $event->getReason());
    $this->assertSame(403, $event->getHttpStatus());

    // After deny(), state reflects the denial.
    $event->deny('Insufficient scope', 403);
    $this->assertTrue($event->isDenied());
    $this->assertSame('Insufficient scope', $event->getReason());
    $this->assertSame(403, $event->getHttpStatus());

    // Second deny() is a no-op — original values preserved.
    $event->deny('Different reason', 401);
    $this->assertTrue($event->isDenied());
    $this->assertSame('Insufficient scope', $event->getReason());
    $this->assertSame(403, $event->getHttpStatus());

    // No allow/undeny API exists.
    $this->assertFalse(method_exists($event, 'allow'));
    $this->assertFalse(method_exists($event, 'undeny'));
  }

}
