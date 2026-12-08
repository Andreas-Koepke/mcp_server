<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Principal;

use Drupal\Core\Session\AccountInterface;

/**
 * Resolves who an MCP request acts for.
 *
 * The SDK binds each MCP session, and each multi round-trip requestState, to
 * this value. A request that resolves to another value gets 404 on the
 * session and fails to verify the requestState.
 *
 * The service is mcp_server.principal_resolver. Decorate it to tell apart
 * callers that act as the same account, for example two OAuth clients of one
 * user: on a simple_oauth request the account is a TokenAuthUser, which
 * carries the consumer. Return a value that stays the same for the life of a
 * session: a value that changes on token refresh ends the client's session.
 */
interface PrincipalResolverInterface {

  /**
   * Resolves the principal of a request made as the account.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account the request is authenticated as.
   *
   * @return non-empty-string
   *   The principal.
   */
  public function resolve(AccountInterface $account): string;

}
