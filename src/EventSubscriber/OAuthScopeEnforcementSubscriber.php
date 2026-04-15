<?php

declare(strict_types=1);

namespace Drupal\mcp_server\EventSubscriber;

use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Service\OAuthScopeValidator;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Enforces OAuth scope requirements on MCP tool calls.
 *
 * @internal Temporary core subscriber. Moves to mcp_server_oauth in phase 4.
 */
final class OAuthScopeEnforcementSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a new OAuthScopeEnforcementSubscriber.
   *
   * @param \Drupal\mcp_server\Service\OAuthScopeValidator $scopeValidator
   *   The OAuth scope validator service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger channel.
   */
  public function __construct(
    private readonly OAuthScopeValidator $scopeValidator,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      McpAuthorizeCallEvent::EVENT_NAME => ['onAuthorizeCall', 0],
    ];
  }

  /**
   * Enforces OAuth scope requirements for tool operations.
   *
   * @param \Drupal\mcp_server\Event\McpAuthorizeCallEvent $event
   *   The authorization event.
   */
  public function onAuthorizeCall(McpAuthorizeCallEvent $event): void {
    $config_entity = $event->operation->configEntity;
    if (!$config_entity instanceof McpToolConfig) {
      return;
    }

    $auth_mode = $config_entity->getAuthenticationMode();
    if ($auth_mode === 'disabled') {
      return;
    }

    $required_scopes = $config_entity->getScopeNames();
    if (empty($required_scopes) && $auth_mode !== 'required') {
      return;
    }

    $token_scopes = $this->scopeValidator->extractTokenScopes();

    // No bearer token present and auth is required.
    if (empty($token_scopes) && $auth_mode === 'required') {
      $event->deny('Authentication required', 401);
      $this->logger->notice(
        'MCP tool @tool denied: no Bearer token provided.',
        ['@tool' => $event->operation->name],
      );
      return;
    }

    // Token present but scopes are insufficient.
    if (!empty($required_scopes)) {
      $result = $this->scopeValidator->validateScopes(
        $required_scopes,
        $token_scopes,
      );

      if (!$result->isValid) {
        $event->deny('Insufficient OAuth scopes', 403);
        $this->logger->notice(
          'MCP tool @tool denied: missing scopes [@missing].',
          [
            '@tool' => $event->operation->name,
            '@missing' => implode(', ', $result->missingScopes),
          ],
        );
      }
    }
  }

}
