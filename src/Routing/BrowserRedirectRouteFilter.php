<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Routing;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\FilterInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouteCollection;

/**
 * Sends a browser opening the MCP endpoint to the browser_redirect page.
 *
 * Decided per request, not in an inbound path processor: Drupal caches the
 * processed path by path alone, and the two clients share a path. The MCP
 * transport never sends a GET that accepts HTML: its own GET asks for an
 * event stream, everything else is a POST or a DELETE.
 */
final class BrowserRedirectRouteFilter implements FilterInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function filter(RouteCollection $collection, Request $request): RouteCollection {
    if ($collection->get('mcp_server.browser_redirect') === NULL) {
      return $collection;
    }
    $collection->remove($this->isRedirected($request) ? 'mcp_server.handle' : 'mcp_server.browser_redirect');
    return $collection;
  }

  /**
   * Whether the request is a browser's and a page to send it to is set.
   */
  private function isRedirected(Request $request): bool {
    if (!$request->isMethod('GET')) {
      return FALSE;
    }
    $types = $request->getAcceptableContentTypes();
    if (!in_array('text/html', $types, TRUE) || in_array('text/event-stream', $types, TRUE)) {
      return FALSE;
    }
    return (string) $this->configFactory->get('mcp_server.settings')->get('browser_redirect') !== '';
  }

}
