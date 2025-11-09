<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Validates OAuth scopes from access tokens.
 *
 * Follows the pattern from jsonrpc_mcp module for extracting and validating
 * OAuth scopes from Simple OAuth tokens. This service provides defensive
 * programming by returning empty arrays on any failure condition.
 */
final class OAuthScopeValidator {

  /**
   * Constructs a new OAuthScopeValidator.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager for loading oauth2_token entities.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack for accessing the current request.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * Extracts OAuth scopes from the current request's access token.
   *
   * This method:
   * - Extracts the Bearer token from the Authorization header
   * - Loads the corresponding oauth2_token entity by token value
   * - Validates the token is not revoked or expired
   * - Extracts and returns the scope IDs from the token.
   *
   * @return array
   *   Array of scope ID strings. Empty array if no token, invalid token,
   *   or if any error occurs during extraction.
   */
  public function extractTokenScopes(): array {
    // Get the current request.
    $request = $this->requestStack->getCurrentRequest();
    if (!$request) {
      return [];
    }

    // Extract Authorization header.
    $authorization = $request->headers->get('Authorization');
    if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
      return [];
    }

    // Extract token value (everything after "Bearer ").
    $token_value = substr($authorization, 7);

    try {
      // Load oauth2_token entity by token value.
      $tokens = $this->entityTypeManager
        ->getStorage('oauth2_token')
        ->loadByProperties(['value' => $token_value]);

      if (empty($tokens)) {
        return [];
      }

      /** @var \Drupal\simple_oauth\Entity\Oauth2TokenInterface $token */
      $token = reset($tokens);

      // Check if token is revoked or expired.
      if ($token->isRevoked() || $token->get('expire')->value < time()) {
        return [];
      }

      // Extract scopes from token using Simple OAuth's scopes field API.
      $scopes_field = $token->get('scopes');
      $scope_ids = [];

      // The scopes field provides a getScopes() method that returns scope IDs.
      foreach ($scopes_field->getScopes() as $scope) {
        $scope_ids[] = $scope;
      }

      return $scope_ids;
    }
    catch (\Exception $e) {
      // Token loading failed, return empty array (defensive programming).
      return [];
    }
  }

  /**
   * Validates that token scopes include all required scopes.
   *
   * This method uses AND logic: ALL required scopes must be present in the
   * token scopes for validation to succeed.
   *
   * @param array $required_scopes
   *   Array of required scope IDs (strings).
   * @param array $token_scopes
   *   Array of scope IDs from the token (strings).
   *
   * @return \Drupal\mcp_server\Service\ScopeValidationResult
   *   Validation result with details about missing scopes.
   */
  public function validateScopes(array $required_scopes, array $token_scopes): ScopeValidationResult {
    // Calculate missing scopes using array_diff (required - token).
    $missing_scopes = array_diff($required_scopes, $token_scopes);

    // Validation succeeds if there are no missing scopes.
    $is_valid = empty($missing_scopes);

    return new ScopeValidationResult(
      isValid: $is_valid,
      missingScopes: array_values($missing_scopes),
      requiredScopes: $required_scopes,
      tokenScopes: $token_scopes,
    );
  }

}
