<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_oauth\Functional;

use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Tests\BrowserTestBase;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Event\McpOperationDescriptor;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Functional coverage for the mcp_server_oauth submodule integration points.
 *
 * AGENTS.md caps modules at one Functional test class with one test method, so
 * each scenario is a private helper. Scenarios target only behavior written by
 * this submodule: the RouteSubscriber's `_auth` option mutation, the
 * McpAuthorizeOAuthSubscriber's denial contract for a tool configured with
 * `authentication_mode: required`, and the third-party settings persistence
 * contract that lets tools opt in to OAuth without OAuth metadata leaking into
 * configs that never enrolled.
 *
 * Full simple_oauth token issuance is deliberately skipped: it exercises
 * framework plumbing (consumer + scope + key material + grant flow) rather
 * than module-owned logic. End-to-end HTTP routing through the MCP SDK is
 * likewise not asserted because the SDK's Protocol catches our
 * McpAuthorizationDeniedException before the controller can translate it to
 * HTTP 401 — that is an architectural gap tracked outside this test.
 * Instead we exercise the subscriber's deny branch by dispatching
 * McpAuthorizeCallEvent directly against the fully booted container, which
 * is the contract the submodule actually owns.
 *
 * @group mcp_server_oauth
 */
#[Group('mcp_server_oauth')]
#[RunTestsInSeparateProcesses]
final class McpServerOAuthTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'file',
    'image',
    'options',
    'serialization',
    'consumers',
    'simple_oauth',
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_test',
    'mcp_server_oauth',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    user_role_grant_permissions('anonymous', [
      'access mcp server',
    ]);
  }

  /**
   * Exercises the submodule's integration surface in a single installation.
   */
  public function testOauthIntegration(): void {
    $this->helperSetupToolWithOauthRequired();
    $this->helperAssertRouteAuthIncludesOauth2();
    $this->helperAssertThirdPartySettingsPersist();
    $this->helperAssertConfigExportCleanWithoutOauth();
    $this->helperAssertSubscriberDeniesWithoutToken();
    $this->helperAssertSubscriberAllowsDisabledMode();
  }

  /**
   * Creates an McpToolConfig with OAuth policy via third-party settings.
   */
  private function helperSetupToolWithOauthRequired(): void {
    $config = McpToolConfig::create([
      'id' => 'protected_tool',
      'mcp_tool_name' => 'Protected Tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ]);
    $config->setThirdPartySetting(
      'mcp_server_oauth',
      'authentication_mode',
      'required',
    );
    $config->setThirdPartySetting(
      'mcp_server_oauth',
      'scopes',
      ['content:read'],
    );
    $config->save();
  }

  /**
   * The RouteSubscriber appends `oauth2` to the MCP handle route's _auth.
   *
   * This is the sole visible effect of the submodule's route alteration; core
   * leaves the route on cookie-only auth until this submodule is installed.
   */
  private function helperAssertRouteAuthIncludesOauth2(): void {
    $route = $this->container->get('router.route_provider')
      ->getRouteByName('mcp_server.handle');
    $auth = $route->getOption('_auth') ?? [];

    $this->assertContains(
      'oauth2',
      $auth,
      'RouteSubscriber must append oauth2 to _auth when the module is on.',
    );
  }

  /**
   * Third-party settings written via the submodule survive a reload.
   *
   * The form alter and entity builder are the submodule's write path; this
   * asserts the namespace it owns is actually persisted and readable.
   */
  private function helperAssertThirdPartySettingsPersist(): void {
    $storage = $this->container->get('entity_type.manager')
      ->getStorage('mcp_tool_config');
    $storage->resetCache(['protected_tool']);
    $reloaded = $storage->load('protected_tool');

    $this->assertInstanceOf(McpToolConfig::class, $reloaded);
    $this->assertSame(
      'required',
      $reloaded->getThirdPartySetting(
        'mcp_server_oauth',
        'authentication_mode',
      ),
    );
    $this->assertSame(
      ['content:read'],
      $reloaded->getThirdPartySetting('mcp_server_oauth', 'scopes'),
    );
  }

  /**
   * Configs that never opted into OAuth carry no mcp_server_oauth namespace.
   *
   * This is the isolation guarantee: simply enabling the submodule must not
   * retroactively annotate every tool config. Only tools that were explicitly
   * configured via the form-alter get the namespace.
   */
  private function helperAssertConfigExportCleanWithoutOauth(): void {
    $clean = McpToolConfig::create([
      'id' => 'unprotected_tool',
      'mcp_tool_name' => 'Unprotected Tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ]);
    $clean->save();

    $storage = $this->container->get('entity_type.manager')
      ->getStorage('mcp_tool_config');
    $storage->resetCache(['unprotected_tool']);
    $reloaded = $storage->load('unprotected_tool');
    $this->assertInstanceOf(McpToolConfig::class, $reloaded);

    // The config entity's exported form must not carry our namespace unless
    // the caller wrote to it. getThirdPartySettings() returns the per-module
    // mapping; absence means a clean config export.
    $this->assertSame(
      [],
      $reloaded->getThirdPartySettings('mcp_server_oauth'),
    );
  }

  /**
   * The subscriber denies an authorize event for a required-OAuth tool.
   *
   * Dispatched against the live container so that the route-altered
   * MCP endpoint's actual subscriber registration is exercised. With no
   * Bearer token in the request stack the validator returns empty scopes
   * and the subscriber must call $event->deny('authentication_required', 401).
   */
  private function helperAssertSubscriberDeniesWithoutToken(): void {
    $config = McpToolConfig::load('protected_tool');
    $this->assertInstanceOf(McpToolConfig::class, $config);
    // Defensive probe: if the third-party setting did not persist, the
    // subscriber would return early and the denial check below would be
    // meaningless. Failing here produces a clearer diagnostic.
    $this->assertSame(
      'required',
      $config->getThirdPartySetting('mcp_server_oauth', 'authentication_mode'),
    );

    $event = new McpAuthorizeCallEvent(
      new McpOperationDescriptor(
        type: McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
        name: 'Protected Tool',
        pluginId: 'tool_api:protected_tool',
        configEntity: $config,
      ),
      new AnonymousUserSession(),
    );

    $dispatcher = $this->container->get('event_dispatcher');
    $dispatcher->dispatch($event, McpAuthorizeCallEvent::EVENT_NAME);

    $this->assertTrue(
      $event->isDenied(),
      'Subscriber must deny when OAuth is required and no token is present.',
    );
    $this->assertSame(401, $event->getHttpStatus());
    $this->assertSame('authentication_required', $event->getReason());
  }

  /**
   * Tools with authentication_mode disabled pass through the subscriber.
   *
   * This pins down the opt-in semantics: the submodule must not block tools
   * that have not enrolled in OAuth, regardless of whether other tools have.
   */
  private function helperAssertSubscriberAllowsDisabledMode(): void {
    $config = McpToolConfig::load('unprotected_tool');
    $this->assertInstanceOf(McpToolConfig::class, $config);

    $event = new McpAuthorizeCallEvent(
      new McpOperationDescriptor(
        type: McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
        name: 'Unprotected Tool',
        pluginId: 'tool_api:unprotected_tool',
        configEntity: $config,
      ),
      new AnonymousUserSession(),
    );

    $dispatcher = $this->container->get('event_dispatcher');
    $dispatcher->dispatch($event, McpAuthorizeCallEvent::EVENT_NAME);

    $this->assertFalse(
      $event->isDenied(),
      'Subscriber must not deny tools that did not opt into OAuth.',
    );
  }

}
