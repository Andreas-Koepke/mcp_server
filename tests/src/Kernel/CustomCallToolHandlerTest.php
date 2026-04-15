<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server\Handler\CustomCallToolHandler;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Server\Session\SessionInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Tests CustomCallToolHandler tool dispatch and authorization.
 *
 * @group mcp_server
 */
final class CustomCallToolHandlerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_test',
    'tool',
    'simple_oauth',
    'consumers',
    'serialization',
    'user',
    'system',
    'file',
    'image',
    'options',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_scope');
    $this->installEntitySchema('oauth2_token');
    $this->installConfig(['user', 'simple_oauth', 'tool', 'mcp_server']);

    // Create a known tool config for test scenarios.
    McpToolConfig::create([
      'id' => 'example_test',
      'mcp_tool_name' => 'Example Test Tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'description' => 'A test tool that echoes a message',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ])->save();
  }

  /**
   * Tests the complete handler workflow in a single method.
   */
  public function testHandlerWorkflow(): void {
    $this->assertToolResolution();
    $this->assertEventDispatch();
    $this->assertUnknownTool();
    // Denial path must be last because expectException
    // terminates the test method on exception.
    $this->assertDenialPath();
  }

  /**
   * Verifies the handler resolves a known tool and produces a response.
   *
   * We verify that the handler finds the registration and
   * dispatches the authorization event before execution. The tool
   * result content is not asserted here because the Tool API
   * plugin may require services unavailable in a kernel test.
   */
  private function assertToolResolution(): void {
    // Use a custom dispatcher so we can verify dispatch happened
    // while also confirming the handler found the registration.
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
    $request = $this->buildCallToolRequest('example_test');
    $response = $handler->handle($request, $session);

    $this->assertNotNull(
      $response,
      'Handler returns a response for a known tool.',
    );
    $this->assertNotNull(
      $response->result ?? NULL,
      'Response contains a result.',
    );

    // The event proves the handler resolved the registration
    // (findRegistration returned non-null) and called authorize().
    $this->assertCount(
      1,
      $dispatched,
      'Authorization event was dispatched for tool resolution.',
    );
    $this->assertSame(
      'example_test',
      $dispatched[0]->operation->name,
    );
  }

  /**
   * Verifies the authorization event carries correct operation metadata.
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
    $request = $this->buildCallToolRequest('example_test');
    $handler->handle($request, $session);

    $this->assertCount(
      1,
      $captured,
      'Authorization event fires exactly once.',
    );

    $event = $captured[0];
    assert($event instanceof McpAuthorizeCallEvent);
    $this->assertSame(
      McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
      $event->operation->type,
      'Event carries operation type "tool".',
    );
    $this->assertSame(
      'tool_api',
      $event->operation->pluginId,
      'Event carries the plugin ID.',
    );
    $this->assertInstanceOf(
      McpToolConfig::class,
      $event->operation->configEntity,
      'Event carries the config entity.',
    );
  }

  /**
   * Verifies a denying subscriber prevents tool execution.
   */
  private function assertDenialPath(): void {
    $subscriber = new class () implements EventSubscriberInterface {

      /**
       * {@inheritdoc}
       */
      public static function getSubscribedEvents(): array {
        return [
          McpAuthorizeCallEvent::EVENT_NAME => ['onAuthorize', 100],
        ];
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
      $request = $this->buildCallToolRequest('example_test');

      $this->expectException(McpAuthorizationDeniedException::class);
      $this->expectExceptionMessage('Test denial');
      $handler->handle($request, $session);
    }
    finally {
      $dispatcher->removeSubscriber($subscriber);
    }
  }

  /**
   * Verifies a non-existent tool returns an error response.
   */
  private function assertUnknownTool(): void {
    $handler = $this->buildHandler();
    $session = $this->createMock(SessionInterface::class);
    $request = $this->buildCallToolRequest('nonexistent_tool');

    $response = $handler->handle($request, $session);
    $this->assertNotNull($response, 'Handler returns a response.');

    // The response should contain an error CallToolResult.
    $result = $response->result ?? NULL;
    $this->assertNotNull($result, 'Response has a result.');
    $this->assertTrue(
      $result->isError ?? FALSE,
      'Unknown tool returns an error result.',
    );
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
   * Builds a CustomCallToolHandler with a specific dispatcher.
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
