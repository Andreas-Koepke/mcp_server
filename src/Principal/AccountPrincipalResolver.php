<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Principal;

use Drupal\Core\Session\AccountInterface;

/**
 * Uses the account ID as the principal.
 *
 * Anonymous callers share the principal of user 0, so an anonymous session
 * still serves any anonymous caller that has its ID.
 */
final class AccountPrincipalResolver implements PrincipalResolverInterface {

  /**
   * {@inheritdoc}
   */
  public function resolve(AccountInterface $account): string {
    return 'user:' . $account->id();
  }

}
