<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

/**
 * Exception thrown when session validation fails.
 *
 * This exception carries HTTP status codes to indicate the type of validation
 * failure:
 * - 401: Authentication failed (missing, expired, or invalid session)
 * - 403: Authorization failed (session mismatch)
 */
final class SessionValidationException extends \Exception {

}
