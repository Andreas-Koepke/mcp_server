<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Controller;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\McpServerController;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kernel tests for McpServerController access control.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Controller\McpServerController
 */
#[Group('mcp_server')]
#[CoversClass(McpServerController::class)]
#[RunTestsInSeparateProcesses]
final class McpServerControllerTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);
  }

  /**
   * Anonymous without permission → JSON-RPC 401 with WWW-Authenticate.
   */
  public function testAnonymousWithoutPermissionReturns401(): void {
    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list'));

    $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    $this->assertStringContainsString('Bearer', $response->headers->get('WWW-Authenticate') ?? '');
    $body = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame(-32001, $body['error']['code']);
  }

  /**
   * Authenticated without permission → JSON-RPC 403.
   */
  public function testAuthenticatedWithoutPermissionReturns403(): void {
    $this->setCurrentUser($this->createUser());

    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list'));

    $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    $body = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame(-32002, $body['error']['code']);
  }

  /**
   * The default transport middleware list does not log the SDK's warning.
   *
   * Core tags none of the SDK's edge middleware, and mcp/sdk warns on every
   * request when the transport gets an empty middleware list.
   */
  public function testDefaultMiddlewareListDoesNotLogEmptyListWarning(): void {
    $this->setUpCurrentUser([], ['access mcp server']);
    $log = new TestLogger();
    $this->container->set('logger.channel.mcp_server', $log);

    $response = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]));

    $this->assertSame(200, $response->getStatusCode());
    $this->assertFalse($log->hasRecordThatContains('empty middleware list'));
  }

}
