<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;

/**
 * Keeps the @internal markers in step with the README's public API list.
 *
 * Every class, interface, trait and enum under src/ must either be listed in
 * the README's "Backward compatibility" section, carry @internal, or be of a
 * kind Drupal core's BC policy already treats as internal. The test reads the
 * source files directly, so it needs neither mcp/sdk nor Drush to autoload.
 *
 * @group mcp_server
 * @coversNothing
 */
#[Group('mcp_server')]
#[CoversNothing]
final class ApiSurfaceTest extends UnitTestCase {

  /**
   * The classes the README lists as public API, in the README's order.
   */
  private const PUBLIC_API = [
    'Drupal\mcp_server\Attribute\Tool',
    'Drupal\mcp_server\Attribute\ResourceProvider',
    'Drupal\mcp_server\Attribute\ResourceTemplateProvider',
    'Drupal\mcp_server\Attribute\ArgumentCompletionProvider',
    'Drupal\mcp_server\Attribute\Notification',
    'Drupal\mcp_server\Plugin\ToolPluginInterface',
    'Drupal\mcp_server\Plugin\ResourceProviderInterface',
    'Drupal\mcp_server\Plugin\ResourceTemplateProviderInterface',
    'Drupal\mcp_server\Plugin\ArgumentCompletionProviderInterface',
    'Drupal\mcp_server\Plugin\NotificationProviderInterface',
    'Drupal\mcp_server\Plugin\ToolPluginBase',
    'Drupal\mcp_server\Plugin\ResourceProviderBase',
    'Drupal\mcp_server\Plugin\ResourceTemplateProviderBase',
    'Drupal\mcp_server\Plugin\ArgumentCompletionProviderBase',
    'Drupal\mcp_server\Plugin\NotificationProviderBase',
    'Drupal\mcp_server\Definition\ToolDefinition',
    'Drupal\mcp_server\Definition\ResourceProviderDefinition',
    'Drupal\mcp_server\Definition\ResourceTemplateProviderDefinition',
    'Drupal\mcp_server\Definition\ArgumentCompletionProviderDefinition',
    'Drupal\mcp_server\Definition\NotificationDefinition',
    'Drupal\mcp_server\Plugin\ToolPluginManager',
    'Drupal\mcp_server\Plugin\ResourceProviderManager',
    'Drupal\mcp_server\Plugin\ResourceTemplateProviderManager',
    'Drupal\mcp_server\Plugin\ArgumentCompletionProviderManager',
    'Drupal\mcp_server\Plugin\NotificationProviderManager',
    'Drupal\mcp_server\McpServerFactory',
    'Drupal\mcp_server\ClientGatewayAwareInterface',
    'Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator',
    'Drupal\mcp_server\Exception\McpAuthorizationDeniedException',
    'Drupal\mcp_server\Entity\McpPromptConfig',
    'Drupal\mcp_server\Resource\CacheableResourceContent',
  ];

  /**
   * Namespace prefixes core's BC policy treats as internal without a marker.
   *
   * The Drush command class is here too: the README says it is not API, and
   * its kernel test subclasses it, which PHPStan forbids for @internal classes.
   */
  private const INTERNAL_BY_POLICY = [
    'Drupal\mcp_server\Controller\\',
    'Drupal\mcp_server\EventSubscriber\\',
    'Drupal\mcp_server\Routing\\',
    'Drupal\mcp_server\CompilerPass\\',
    'Drupal\mcp_server\Drush\\',
    'Drupal\mcp_server\McpServerServiceProvider',
  ];

  /**
   * Each src/ declaration is public API, @internal, or internal by policy.
   */
  public function testEveryClassIsListedOrInternal(): void {
    $declarations = $this->scanDeclarations();
    self::assertNotEmpty($declarations);

    $violations = [];
    foreach ($declarations as $name => $internal) {
      if (in_array($name, self::PUBLIC_API, TRUE)) {
        if ($internal) {
          $violations[] = "$name is listed as public API but carries @internal.";
        }
        continue;
      }
      if ($internal || $this->isInternalByPolicy($name)) {
        continue;
      }
      $violations[] = "$name is neither public API nor @internal. Add it to the README's public API list and ApiSurfaceTest::PUBLIC_API, or mark it @internal.";
    }

    foreach (self::PUBLIC_API as $name) {
      if (!array_key_exists($name, $declarations)) {
        $violations[] = "$name is listed as public API but does not exist under src/.";
      }
    }

    self::assertSame([], $violations, implode("\n", $violations));
  }

  /**
   * Maps each declared name under src/ to whether its docblock has @internal.
   *
   * @return array<string, bool>
   *   Fully qualified names keyed to their @internal flag.
   */
  private function scanDeclarations(): array {
    $src = dirname(__DIR__, 3) . '/src';
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
    $declarations = [];
    foreach ($files as $file) {
      if ($file->getExtension() !== 'php') {
        continue;
      }
      $code = file_get_contents($file->getPathname());
      self::assertIsString($code);
      self::assertSame(1, preg_match('/^namespace\s+([^;\s]+);/m', $code, $namespace), "No namespace in {$file->getPathname()}.");
      $count = preg_match_all('/^(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+(\w+)/m', $code, $matches, PREG_OFFSET_CAPTURE);
      self::assertSame(1, $count, "Expected exactly one declaration in {$file->getPathname()}.");
      [$short, $offset] = $matches[1][0];
      $comments = [];
      preg_match_all('#/\*\*.*?\*/#s', substr($code, 0, $offset), $comments);
      $docblock = $comments[0] === [] ? '' : end($comments[0]);
      $declarations[$namespace[1] . '\\' . $short] = (bool) preg_match('/^\s*\*\s*@internal\b/m', $docblock);
    }
    ksort($declarations);
    return $declarations;
  }

  /**
   * Whether a name falls under a prefix core's BC policy treats as internal.
   */
  private function isInternalByPolicy(string $name): bool {
    foreach (self::INTERNAL_BY_POLICY as $prefix) {
      if ($name === $prefix || str_starts_with($name, $prefix)) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
