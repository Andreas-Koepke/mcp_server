<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\EventSubscriber;

use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server_oauth\Service\OAuthScopeValidator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Enforces OAuth scope-based authorization for MCP operations.
 *
 * Reads per-operation OAuth policy from third-party settings on the
 * operation's config entity. When the policy requires OAuth, validates
 * the access token scopes and denies the event with a 401 (missing
 * credentials) or 403 (insufficient scope) HTTP status on failure.
 */
final class McpAuthorizeOAuthSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly OAuthScopeValidator $scopeValidator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // The handler dispatches with the EVENT_NAME string, not the FQCN, so
    // listeners must subscribe by that name to actually fire.
    return [
      McpAuthorizeCallEvent::EVENT_NAME => 'onAuthorize',
    ];
  }

  /**
   * Authorizes an MCP operation against its configured OAuth policy.
   *
   * @param \Drupal\mcp_server\Event\McpAuthorizeCallEvent $event
   *   The authorize call event.
   */
  public function onAuthorize(McpAuthorizeCallEvent $event): void {
    $config_entity = $event->operation->configEntity;
    if ($config_entity === NULL) {
      return;
    }

    $auth_mode = $config_entity->getThirdPartySetting(
      'mcp_server_oauth',
      'authentication_mode',
      'disabled',
    );
    if ($auth_mode !== 'required') {
      return;
    }

    $required_scopes = $config_entity->getThirdPartySetting(
      'mcp_server_oauth',
      'scopes',
      [],
    );

    // Extract the token scopes once. An empty array means either no Bearer
    // token was provided or token validation failed. That distinction drives
    // the 401 vs 403 response below.
    $token_scopes = $this->scopeValidator->extractTokenScopes();
    $result = $this->scopeValidator->validateScopes(
      $required_scopes,
      $token_scopes,
    );
    if ($result->isValid) {
      return;
    }

    // Without any token scopes the client is effectively unauthenticated,
    // so signal 401 and ask for credentials. When some scopes are present
    // but not the ones required, the client is authenticated but lacks
    // privilege — signal 403 with insufficient_scope.
    if ($token_scopes === []) {
      $event->deny('authentication_required', 401);
      return;
    }

    $event->deny('insufficient_scope', 403);
  }

}
