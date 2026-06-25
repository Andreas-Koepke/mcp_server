<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Plugin\Discovery;

use Drupal\Component\Plugin\Discovery\DiscoveryInterface;
use Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the wire-name-safe derivative plugin ID separator.
 *
 * Guards issue #3585896: tool/prompt/resource names are exposed verbatim as
 * MCP wire names, and strict clients (Claude Desktop, OpenAI, GitHub Copilot)
 * accept only `^[a-zA-Z0-9_]{1,64}$`. A `.` or `-` separator breaks them, so
 * the encoded ID must stay within that pattern and still decode cleanly.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator
 */
#[Group('mcp_server')]
final class WireSafeDerivativeDiscoveryDecoratorTest extends UnitTestCase {

  /**
   * The strict tool-name pattern enforced by the most restrictive clients.
   */
  private const STRICT_CLIENT_PATTERN = '/^[a-zA-Z0-9_]{1,64}$/';

  /**
   * Encoded names match the strictest client pattern and round-trip back.
   */
  public function testEncodedNameIsStrictClientSafeAndDecodes(): void {
    $decorator = new WireSafeDerivativeDiscoveryDecorator(
      $this->createMock(DiscoveryInterface::class),
    );

    $encode = new \ReflectionMethod($decorator, 'encodePluginId');
    $decode = new \ReflectionMethod($decorator, 'decodePluginId');

    $encoded = $encode->invoke($decorator, 'tool_api', 'tool_belt_entity_list');
    $this->assertSame('tool_api__tool_belt_entity_list', $encoded);
    $this->assertMatchesRegularExpression(self::STRICT_CLIENT_PATTERN, $encoded);

    // The single underscores in both halves must not confuse the split: the
    // base id is recovered from the first double-underscore only.
    $this->assertSame(['tool_api', 'tool_belt_entity_list'], $decode->invoke($decorator, $encoded));

    // A base plugin id with no derivative stays untouched.
    $this->assertSame('tool_api', $encode->invoke($decorator, 'tool_api', ''));
    $this->assertSame(['tool_api', ''], $decode->invoke($decorator, 'tool_api'));
  }

}
