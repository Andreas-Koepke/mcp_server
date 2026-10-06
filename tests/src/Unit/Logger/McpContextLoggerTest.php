<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Logger;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\mcp_server\Logger\McpContextLogger;
use Drupal\Tests\UnitTestCase;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Request\CallToolRequest;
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
   * Tests that payloads stay out of the log by default (#3585937).
   *
   * JSON-RPC messages are reduced to their method or ID, and the raw input,
   * tool arguments, and tool results are left out.
   */
  public function testPayloadsAreLeftOutByDefault(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner);
    $request = (new CallToolRequest('echo', ['text' => 'secret']))->withId(7);

    $logger->log(LogLevel::INFO, 'Received message to process.', [
      'message' => '{"jsonrpc":"2.0","method":"tools/call","params":{"arguments":{"text":"secret"}}}',
    ]);
    $logger->log(LogLevel::INFO, 'Handling request.', ['request' => $request]);
    $logger->log(LogLevel::DEBUG, 'Tool executed successfully', [
      'name' => 'echo',
      'arguments' => ['text' => 'secret'],
      'structured_content' => ['echoed' => 'secret'],
    ]);
    $logger->log(LogLevel::INFO, 'Handling response from client.', [
      'response' => new Response(7, ['content' => 'secret']),
    ]);

    $this->assertSame('Received message to process.', $inner->records[0]['message']);
    $this->assertSame('Handling request. request="@mcp_request"', $inner->records[1]['message']);
    $this->assertSame('tools/call', $inner->records[1]['context']['@mcp_request']);
    $this->assertSame('Tool executed successfully name="@mcp_name"', $inner->records[2]['message']);
    $this->assertSame('Handling response from client. response="@mcp_response"', $inner->records[3]['message']);
    $this->assertSame('7', $inner->records[3]['context']['@mcp_response']);
    foreach ($inner->records as $record) {
      $this->assertStringNotContainsString('secret', json_encode($record['context'], JSON_THROW_ON_ERROR));
    }
  }

  /**
   * Tests that the payload setting logs JSON-RPC messages in full.
   */
  public function testPayloadsAreLoggedWhenEnabled(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner, TRUE);
    $request = (new CallToolRequest('echo', ['text' => 'secret']))->withId(7);

    $logger->log(LogLevel::INFO, 'Handling request.', ['request' => $request]);

    $this->assertStringContainsString('"text":"secret"', $inner->records[0]['context']['@mcp_request']);
  }

  /**
   * Tests that array context is JSON-encoded when payloads are enabled.
   */
  public function testComplexContextIsSurfaced(): void {
    $inner = new TestLogger();
    $logger = new McpContextLogger($inner, TRUE);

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
    $logger = new McpContextLogger($inner, TRUE);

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
