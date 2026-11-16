<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Routing;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\BrowserRedirectController;
use Drupal\mcp_server\Routing\BrowserRedirectRouteFilter;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A browser on the MCP endpoint goes to browser_redirect; MCP clients do not.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(BrowserRedirectRouteFilter::class)]
#[CoversClass(BrowserRedirectController::class)]
#[RunTestsInSeparateProcesses]
final class BrowserRedirectTest extends KernelTestBase {

  use RequestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * The Accept header a browser sends for a page.
   */
  private const BROWSER_ACCEPT = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);
  }

  /**
   * Browsers are redirected only once a target is set, to a path or a URL.
   */
  public function testBrowserIsRedirected(): void {
    // The anonymous visitor lacks 'access mcp server', the usual case.
    $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->get(self::BROWSER_ACCEPT)->getStatusCode());

    $this->setTarget('/user/login');
    $response = $this->get(self::BROWSER_ACCEPT);
    $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    $this->assertStringEndsWith('/user/login', $response->headers->get('Location'));

    $this->setTarget('https://example.com/connect');
    $response = $this->get(self::BROWSER_ACCEPT);
    $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    $this->assertSame('https://example.com/connect', $response->headers->get('Location'));
  }

  /**
   * MCP clients on the same URL still reach the server.
   */
  public function testMcpClientsReachServer(): void {
    $this->setTarget('/user/login');

    // The transport's GET, which opens an event stream.
    $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->get('text/event-stream')->getStatusCode());
    // A GET that accepts anything is no browser asking for a page.
    $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->get('*/*')->getStatusCode());
    $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->doRequest($this->buildJsonRpcRequest('initialize'))->getStatusCode());
  }

  /**
   * Sets the browser_redirect target.
   */
  private function setTarget(string $target): void {
    $this->config('mcp_server.settings')->set('browser_redirect', $target)->save();
  }

  /**
   * Sends a GET to /mcp with the given Accept header.
   */
  private function get(string $accept): Response {
    return $this->doRequest(Request::create('/mcp', 'GET', server: ['HTTP_ACCEPT' => $accept]));
  }

}
