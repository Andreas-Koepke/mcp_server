<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability\Loader;

use Drupal\mcp_server\Capability\FiberShield;
use Mcp\Server\Capability\Completion\ProviderInterface;

/**
 * Shields completion/complete from Drupal's suspends.
 *
 * The SDK's CompletionCompleteHandler calls completion providers directly
 * rather than through the reference handler, so ShieldedReferenceHandler
 * never sees them. A provider that loads an entity would otherwise suspend
 * the session fiber. See FiberShield.
 *
 * @internal
 */
final readonly class ShieldedCompletionProvider implements ProviderInterface {

  /**
   * Constructs a ShieldedCompletionProvider.
   *
   * @param \Mcp\Server\Capability\Completion\ProviderInterface $inner
   *   The provider doing the actual completion.
   */
  public function __construct(
    private ProviderInterface $inner,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getCompletions(string $currentValue): array {
    return FiberShield::run(fn (): array => $this->inner->getCompletions($currentValue));
  }

}
