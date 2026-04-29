<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\EventSubscriber;

use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\mcp_server_oauth\Service\OAuthScopeValidator;
use Mcp\Event\RequestEvent;
use Mcp\Schema\Request\CallToolRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Enforces OAuth scope-based authorization for MCP tool calls.
 *
 * Subscribes to the SDK's {@see RequestEvent}, intercepts every
 * {@see CallToolRequest}, looks up the matching `mcp_tool_config` entity by
 * tool name, and validates the request's bearer-token scopes against the
 * `authentication_mode` and `scopes` third-party settings stored on that
 * entity. On failure it throws {@see McpAuthorizationDeniedException}, which
 * the controller translates to HTTP 401 (missing credentials) or 403
 * (insufficient scope).
 *
 * Tools without a backing `mcp_tool_config` entity (e.g. static plugins like
 * `echo`) are unaffected. The submodule treats those as opt-out.
 */
final class McpAuthorizeOAuthSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly OAuthScopeValidator $scopeValidator,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      RequestEvent::class => 'onRequest',
    ];
  }

  /**
   * Validates OAuth scopes before the SDK dispatches a tool call.
   */
  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    if (!$request instanceof CallToolRequest) {
      return;
    }

    $config_entity = $this->loadToolConfig($request->name);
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
      throw new McpAuthorizationDeniedException('authentication_required', 401);
    }

    throw new McpAuthorizationDeniedException('insufficient_scope', 403);
  }

  /**
   * Locates an `mcp_tool_config` entity whose derivative matches the name.
   *
   * The MCP wire name follows the `<base>.<config_id>` shape used by the
   * tool bridge's `McpToolConfigDeriver`. Scanning enabled entities lets
   * the OAuth submodule stay agnostic of the bridge's encoding rules.
   */
  private function loadToolConfig(string $tool_name): ?ConfigEntityInterface {
    try {
      $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    }
    catch (InvalidPluginDefinitionException | PluginNotFoundException) {
      return NULL;
    }

    foreach ($storage->loadMultiple() as $entity) {
      if (!$entity instanceof ConfigEntityInterface || !$entity->status()) {
        continue;
      }
      if (str_ends_with($tool_name, '.' . $entity->id())) {
        return $entity;
      }
    }

    return NULL;
  }

}
