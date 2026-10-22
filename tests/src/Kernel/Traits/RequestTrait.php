<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Traits;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Builds JSON-RPC requests and passes them through the HTTP kernel.
 *
 * Its doRequest() mirrors \Drupal\Tests\canvas\Kernel\Traits\RequestTrait.
 */
trait RequestTrait {

  /**
   * Builds a POST request to /mcp with a JSON-RPC payload.
   *
   * Accepts both JSON and an event stream, as MCP clients must.
   *
   * @param string $method
   *   JSON-RPC method name.
   * @param array<string, mixed> $params
   *   Method parameters.
   * @param string|null $session_id
   *   The Mcp-Session-Id header value, if any.
   * @param string|null $protocol_version
   *   The MCP-Protocol-Version header value, if any.
   * @param int $id
   *   JSON-RPC request id.
   */
  protected function buildJsonRpcRequest(
    string $method,
    array $params = [],
    ?string $session_id = NULL,
    ?string $protocol_version = NULL,
    int $id = 1,
  ): Request {
    $server = [
      'CONTENT_TYPE' => 'application/json',
      'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
    if ($session_id !== NULL) {
      $server['HTTP_MCP_SESSION_ID'] = $session_id;
    }
    if ($protocol_version !== NULL) {
      $server['HTTP_MCP_PROTOCOL_VERSION'] = $protocol_version;
    }
    return Request::create('/mcp', 'POST', [], [], [], $server, json_encode([
      'jsonrpc' => '2.0',
      'id' => $id,
      'method' => $method,
      'params' => $params,
    ], JSON_THROW_ON_ERROR));
  }

  /**
   * Passes a request to the HTTP kernel and returns the response.
   *
   * Leaves $catch at its default TRUE so a thrown AccessDeniedHttpException is
   * turned into the kernel EXCEPTION event that McpExceptionSubscriber maps to
   * a JSON-RPC response, rather than propagating out of the kernel.
   */
  protected function doRequest(Request $request): Response {
    // KernelTestBase::bootKernel() pushes a bogus Request::create('/') onto
    // the stack so the container can boot and URL generation works. The kernel
    // treats whatever is already on the stack as the main request, so that
    // bogus entry has to be drained before each call or the kernel never sees
    // the request under test.
    $request_stack = $this->container->get('request_stack');
    while ($request_stack->getCurrentRequest() !== NULL) {
      $request_stack->pop();
    }
    return $this->container->get('http_kernel')->handle($request);
  }

}
