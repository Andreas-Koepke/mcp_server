<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\Handler\CustomCallToolHandler;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Server\Session\SessionInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Tests CustomCallToolHandler dispatch against deriver-backed tools.
 *
 * @group mcp_server_tool_bridge
 */
final class CustomCallToolHandlerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_test',
    'tool',
    'user',
    'system',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    McpToolConfig::create([
      'id' => 'example_test',
      'mcp_tool_name' => 'Example Test Tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'description' => 'A test tool that echoes a message',
      'status' => TRUE,
    ])->save();
  }

  /**
   * Exercises resolution, event dispatch, denial, and unknown tool paths.
   */
  public function testHandlerWorkflow(): void {
    $this->assertToolResolution();
    $this->assertEventDispatch();
    $this->assertUnknownTool();
    // Denial path must be last because expectException terminates the test.
    $this->assertDenialPath();
  }

  /**
   * Handler resolves a known tool and dispatches the authorize event.
   */
  private function assertToolResolution(): void {
    $dispatched = new \ArrayObject();
    $dispatcher = new EventDispatcher();
    $dispatcher->addListener(
      McpAuthorizeCallEvent::EVENT_NAME,
      static function (McpAuthorizeCallEvent $event) use ($dispatched): void {
        $dispatched->append($event);
      },
    );

    $handler = $this->buildHandlerWithDispatcher($dispatcher);
    $session = $this->createMock(SessionInterface::class);
    $request = $this->buildCallToolRequest('Example Test Tool');
    $response = $handler->handle($request, $session);

    $this->assertNotNull($response);
    $this->assertNotNull($response->result ?? NULL);
    $this->assertCount(1, $dispatched);
    $this->assertSame('Example Test Tool', $dispatched[0]->operation->name);
  }

  /**
   * Authorization event carries operation metadata including config entity.
   */
  private function assertEventDispatch(): void {
    $captured = new \ArrayObject();
    $dispatcher = new EventDispatcher();
    $dispatcher->addListener(
      McpAuthorizeCallEvent::EVENT_NAME,
      static function (McpAuthorizeCallEvent $event) use ($captured): void {
        $captured->append($event);
      },
    );

    $handler = $this->buildHandlerWithDispatcher($dispatcher);
    $session = $this->createMock(SessionInterface::class);
    $request = $this->buildCallToolRequest('Example Test Tool');
    $handler->handle($request, $session);

    $event = $captured[0];
    assert($event instanceof McpAuthorizeCallEvent);
    $this->assertSame(
      McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
      $event->operation->type,
    );
    $this->assertStringStartsWith('tool_api', $event->operation->pluginId);
    $this->assertInstanceOf(McpToolConfig::class, $event->operation->configEntity);
  }

  /**
   * A denying subscriber stops tool execution with the expected exception.
   */
  private function assertDenialPath(): void {
    $subscriber = new class () implements EventSubscriberInterface {

      /**
       * {@inheritdoc}
       */
      public static function getSubscribedEvents(): array {
        return [McpAuthorizeCallEvent::EVENT_NAME => ['onAuthorize', 100]];
      }

      /**
       * Denies the operation.
       */
      public function onAuthorize(McpAuthorizeCallEvent $event): void {
        $event->deny('Test denial', 403);
      }

    };

    $dispatcher = $this->container->get('event_dispatcher');
    assert($dispatcher instanceof EventDispatcherInterface);
    $dispatcher->addSubscriber($subscriber);

    try {
      $handler = $this->buildHandler();
      $session = $this->createMock(SessionInterface::class);
      $request = $this->buildCallToolRequest('Example Test Tool');

      $this->expectException(McpAuthorizationDeniedException::class);
      $this->expectExceptionMessage('Test denial');
      $handler->handle($request, $session);
    }
    finally {
      $dispatcher->removeSubscriber($subscriber);
    }
  }

  /**
   * Unknown tools surface as error responses rather than exceptions.
   */
  private function assertUnknownTool(): void {
    $handler = $this->buildHandler();
    $session = $this->createMock(SessionInterface::class);
    $request = $this->buildCallToolRequest('nonexistent_tool');

    $response = $handler->handle($request, $session);
    $this->assertNotNull($response);
    $result = $response->result ?? NULL;
    $this->assertNotNull($result);
    $this->assertTrue($result->isError ?? FALSE);
  }

  /**
   * Builds a CustomCallToolHandler from the container.
   */
  private function buildHandler(): CustomCallToolHandler {
    $dispatcher = $this->container->get('event_dispatcher');
    assert($dispatcher instanceof EventDispatcherInterface);
    return $this->buildHandlerWithDispatcher($dispatcher);
  }

  /**
   * Builds a CustomCallToolHandler with an injected dispatcher.
   */
  private function buildHandlerWithDispatcher(
    EventDispatcherInterface $dispatcher,
  ): CustomCallToolHandler {
    $tool_manager = $this->container->get('plugin.manager.mcp_server.tool');
    assert($tool_manager instanceof ToolPluginManager);
    $logger = $this->container->get('logger.channel.mcp_server');
    $current_user = $this->container->get('current_user');
    assert($current_user instanceof AccountProxyInterface);
    $request_stack = $this->container->get('request_stack');

    return new CustomCallToolHandler(
      $tool_manager,
      $dispatcher,
      $logger,
      $current_user,
      $request_stack,
    );
  }

  /**
   * Builds a CallToolRequest for the given MCP tool name.
   */
  private function buildCallToolRequest(
    string $tool_name,
    array $arguments = ['message' => 'test'],
  ): CallToolRequest {
    $request = new CallToolRequest($tool_name, $arguments);
    return $request->withId('test-request-1');
  }

}
