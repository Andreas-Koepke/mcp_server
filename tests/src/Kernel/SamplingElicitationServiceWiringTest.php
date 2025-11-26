<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Elicitation\ElicitationCoordinator;
use Drupal\mcp_server\PendingRequest\PendingRequestRepository;
use Drupal\mcp_server\Sampling\SamplingCoordinator;
use Drupal\mcp_server\Session\DbSessionManager;
use Drupal\mcp_server\Streaming\StreamingResponseEmitter;

/**
 * Tests service wiring for sampling and elicitation components.
 *
 * @group mcp_server
 */
final class SamplingElicitationServiceWiringTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'simple_oauth',
    'consumers',
    'serialization',
    'user',
    'system',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('mcp_server', ['mcp_pending_request', 'mcp_session_metadata']);
    $this->installConfig(['mcp_server']);
  }

  /**
   * Tests all services are wired correctly.
   */
  public function testServicesAreWired(): void {
    $services = [
      'mcp_server.db_session_manager' => DbSessionManager::class,
      'mcp_server.pending_request_repository' => PendingRequestRepository::class,
      'mcp_server.sampling_coordinator' => SamplingCoordinator::class,
      'mcp_server.elicitation_coordinator' => ElicitationCoordinator::class,
      'mcp_server.streaming_response_emitter' => StreamingResponseEmitter::class,
    ];

    foreach ($services as $serviceId => $expectedClass) {
      $service = $this->container->get($serviceId);
      $this->assertInstanceOf(
        $expectedClass,
        $service,
        "Service {$serviceId} should be instance of {$expectedClass}"
      );
    }
  }

  /**
   * Tests configuration schema is valid.
   */
  public function testConfigurationSchema(): void {
    $config = $this->config('mcp_server.settings');

    // Verify pending request configuration.
    $this->assertIsInt($config->get('pending.poll_interval_ms'));
    $this->assertIsInt($config->get('pending.sampling_timeout'));
    $this->assertIsInt($config->get('pending.elicitation_timeout'));
  }

  /**
   * Tests coordinators can access repository.
   */
  public function testCoordinatorsAccessRepository(): void {
    $samplingCoordinator = $this->container->get('mcp_server.sampling_coordinator');
    $elicitationCoordinator = $this->container->get('mcp_server.elicitation_coordinator');

    // Verify services are properly constructed and dependencies injected.
    // These assertions ensure service wiring works correctly.
    $this->assertInstanceOf(SamplingCoordinator::class, $samplingCoordinator);
    $this->assertInstanceOf(ElicitationCoordinator::class, $elicitationCoordinator);
  }

}
