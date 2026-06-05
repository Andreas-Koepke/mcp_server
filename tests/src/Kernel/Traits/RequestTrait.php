<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Traits;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes requests through the HTTP kernel inside kernel tests.
 *
 * Mirrors \Drupal\Tests\canvas\Kernel\Traits\RequestTrait.
 */
trait RequestTrait {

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
