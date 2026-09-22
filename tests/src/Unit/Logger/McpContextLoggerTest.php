<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Logger;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\mcp_server\Logger\McpContextLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LogLevel;

/**
 * Tests McpContextLogger decorator business logic.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Logger\McpContextLogger
 */
#[CoversClass(McpContextLogger::class)]
#[Group('mcp_server')]
final class McpContextLoggerTest extends UnitTestCase {

  /**
   * Tests that unreferenced context values are appended as message suffixes.
   */
  public function testContextSurfacing(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::INFO, 'Something happened', [
      'session_id' => 'abc-123',
      'method' => 'tools/call',
    ]);

    $record = $inner->records[0];
    $this->assertSame('Something happened session_id="@mcp_session_id" method="@mcp_method"', $record['message']);
    $this->assertSame('abc-123', $record['context']['@mcp_session_id']);
    $this->assertSame('tools/call', $record['context']['@mcp_method']);
  }

  /**
   * Tests that exception context is expanded using Error::decodeException().
   */
  public function testExceptionContextHandling(): void {
    $exception = new \RuntimeException('Connection refused');
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::ERROR, 'Request failed', ['exception' => $exception]);

    $record = $inner->records[0];
    $this->assertStringContainsString('exception_type="@mcp_exception_type"', $record['message']);
    $this->assertSame($exception, $record['context']['exception']);
    $this->assertSame(\RuntimeException::class, $record['context']['@mcp_exception_type']);
    $this->assertSame('Connection refused', $record['context']['@mcp_exception_message']);
    $this->assertArrayHasKey('@mcp_exception_function', $record['context']);
    $this->assertArrayHasKey('@mcp_exception_file', $record['context']);
    $this->assertArrayHasKey('@mcp_exception_line', $record['context']);
    $this->assertArrayHasKey('@mcp_exception_backtrace_string', $record['context']);
  }

  /**
   * Tests that PSR-3 {placeholder} keys are not duplicated in the suffix.
   */
  public function testPsr3PlaceholdersAreSkipped(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::WARNING, 'Tool {tool} not found', ['tool' => 'my_tool']);

    $record = $inner->records[0];
    $this->assertSame('Tool {tool} not found', $record['message']);
    $this->assertArrayNotHasKey('@mcp_tool', $record['context']);
  }

  /**
   * Tests that Drupal-native @key placeholders are skipped, not duplicated.
   */
  public function testDrupalNativePlaceholdersAreSkipped(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::ERROR, 'MCP Server build failed: @message | @trace', [
      '@message' => 'Boom',
      '@trace' => '#0 /x.php(1)',
    ]);

    $record = $inner->records[0];
    $this->assertSame('MCP Server build failed: @message | @trace', $record['message']);
    $this->assertArrayNotHasKey('@mcp_@message', $record['context']);
    $this->assertArrayNotHasKey('@mcp_@trace', $record['context']);
  }

  /**
   * Tests that a sigil-less substring key is still surfaced as a suffix.
   *
   * Guards against the Drupal-sigil skip branch over-skipping keys whose name
   * happens to be a substring of the message but lack a leading @/%/: sigil.
   */
  public function testSigillessSubstringKeyStillSurfaced(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::ERROR, 'Tool failed', ['Tool' => 'x']);

    $record = $inner->records[0];
    $this->assertSame('Tool failed Tool="@mcp_Tool"', $record['message']);
    $this->assertSame('x', $record['context']['@mcp_Tool']);
  }

  /**
   * Tests that enum context values are always surfaced via ->name.
   */
  public function testEnumContextIsSurfaced(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::INFO, 'Status changed', [
      'status' => McpContextLoggerTestStatus::Active,
    ]);

    $record = $inner->records[0];
    $this->assertSame('Status changed status="@mcp_status"', $record['message']);
    $this->assertSame('Active', $record['context']['@mcp_status']);
  }

  /**
   * Tests that array context is JSON-encoded and appended as a suffix.
   */
  public function testComplexContextIsSurfaced(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::DEBUG, 'Processing request', [
      'arguments' => ['bundle' => 'image', 'name' => 'test'],
    ]);

    $record = $inner->records[0];
    $this->assertStringContainsString('arguments="@mcp_arguments"', $record['message']);
    $this->assertSame('{"bundle":"image","name":"test"}', $record['context']['@mcp_arguments']);
  }

  /**
   * Tests that a non-Throwable 'exception' key is treated as a scalar value.
   */
  public function testNonThrowableExceptionTreatedAsScalar(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::WARNING, 'Some warning', ['exception' => 'not a throwable']);

    $record = $inner->records[0];
    $this->assertSame('Some warning exception="@mcp_exception"', $record['message']);
    $this->assertSame('not a throwable', $record['context']['@mcp_exception']);
  }

  /**
   * Tests that large JSON-encoded context values are truncated to 2000 chars.
   */
  public function testComplexContextIsTruncated(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);

    $logger->log(LogLevel::DEBUG, 'Big payload', [
      'data' => array_fill(0, 200, str_repeat('x', 20)),
    ]);

    $record = $inner->records[0];
    $this->assertArrayHasKey('@mcp_data', $record['context']);
    $this->assertLessThanOrEqual(2003, \strlen($record['context']['@mcp_data']));
    $this->assertStringEndsWith('...', $record['context']['@mcp_data']);
  }

}

/**
 * Test fixture enum for McpContextLogger context surfacing tests.
 */
enum McpContextLoggerTestStatus {
  case Active;
  case Inactive;
}
