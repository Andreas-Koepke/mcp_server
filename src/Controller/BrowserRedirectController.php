<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Url;

/**
 * Redirects a browser on the MCP endpoint; see BrowserRedirectRouteFilter.
 */
final class BrowserRedirectController extends ControllerBase {

  /**
   * Redirects to the browser_redirect path or URL.
   */
  public function redirectBrowser(): TrustedRedirectResponse {
    $config = $this->config('mcp_server.settings');
    $target = (string) $config->get('browser_redirect');
    $url = UrlHelper::isExternal($target) ? Url::fromUri($target) : Url::fromUserInput($target);
    $generated = $url->setAbsolute()->toString(TRUE);
    return (new TrustedRedirectResponse($generated->getGeneratedUrl()))
      ->addCacheableDependency($generated)
      ->addCacheableDependency($config);
  }

}
