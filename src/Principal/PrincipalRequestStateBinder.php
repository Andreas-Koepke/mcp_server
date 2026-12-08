<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Principal;

use Drupal\Core\Session\AccountProxyInterface;
use Mcp\Schema\JsonRpc\Request;
use Mcp\Server\Authorization\AccessToken;
use Mcp\Server\Stateless\RequestStateBinderInterface;

/**
 * Binds a requestState to the Drupal principal as well as its request.
 *
 * The SDK's OriginatingRequestBinder binds the method, the tool, prompt or
 * resource, and the arguments. Its principal comes from an SDK AccessToken,
 * which Drupal's authentication never provides, so without this a state
 * minted for one account verifies on another.
 */
final readonly class PrincipalRequestStateBinder implements RequestStateBinderInterface {

  /**
   * Constructs a PrincipalRequestStateBinder.
   *
   * @param \Mcp\Server\Stateless\RequestStateBinderInterface $inner
   *   Binds the method, the tool, prompt or resource, and the arguments.
   * @param \Drupal\mcp_server\Principal\PrincipalResolverInterface $principalResolver
   *   Turns the account into the principal sessions are bound to as well.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The account the request is authenticated as.
   */
  public function __construct(
    private RequestStateBinderInterface $inner,
    private PrincipalResolverInterface $principalResolver,
    private AccountProxyInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function bind(Request $request, ?AccessToken $accessToken): string {
    return json_encode([
      'request' => $this->inner->bind($request, $accessToken),
      'principal' => $this->principalResolver->resolve($this->currentUser->getAccount()),
    ], JSON_THROW_ON_ERROR);
  }

}
