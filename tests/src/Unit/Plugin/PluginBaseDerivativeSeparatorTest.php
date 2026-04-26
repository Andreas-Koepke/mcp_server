<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Plugin;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Asserts every mcp_server plugin base class declares DERIVATIVE_SEPARATOR='.'.
 *
 * Drupal core's DerivativeDiscoveryDecorator hardcodes ":" as the encoded
 * separator between base ID and derivative ID. The MCP NameValidator rejects
 * ":" in tool/prompt/resource names, so mcp_server replaces the discovery
 * decorator with one that uses ".". The DERIVATIVE_SEPARATOR constant on each
 * base class keeps PluginBase::getBaseId()/getDerivativeId() introspection in
 * sync with that encoding. If a future base class is added under src/Plugin/
 * without overriding the constant, this test fires at CI time.
 */
#[Group('mcp_server')]
final class PluginBaseDerivativeSeparatorTest extends UnitTestCase {

  /**
   * Every *Base.php under src/Plugin/ must declare DERIVATIVE_SEPARATOR='.'.
   */
  public function testAllBaseClassesUseDotSeparator(): void {
    $plugin_dir = realpath(__DIR__ . '/../../../../src/Plugin');
    self::assertNotFalse($plugin_dir, 'src/Plugin directory exists.');

    $base_files = glob($plugin_dir . '/*Base.php');
    self::assertNotEmpty($base_files, 'Found at least one *Base.php class.');

    foreach ($base_files as $file) {
      $class = 'Drupal\\mcp_server\\Plugin\\' . basename($file, '.php');
      self::assertTrue(
        defined($class . '::DERIVATIVE_SEPARATOR'),
        sprintf('%s must define DERIVATIVE_SEPARATOR', $class),
      );
      self::assertSame(
        '.',
        $class::DERIVATIVE_SEPARATOR,
        sprintf('%s::DERIVATIVE_SEPARATOR must be "."', $class),
      );
    }
  }

}
