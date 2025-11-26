<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Streaming;

/**
 * Helper service for emitting Server-Sent Events (SSE).
 *
 * Manages SSE formatting, keep-alive timing, and connection monitoring during
 * streaming response delivery. Follows the SSE specification for event-stream
 * format and provides utilities for maintaining responsive connections during
 * long-polling operations.
 */
final class StreamingResponseEmitter {

  /**
   * Timestamp of last keep-alive emission.
   */
  private int $lastKeepAlive = 0;

  /**
   * Emits an SSE event with structured data.
   *
   * Formats and outputs an SSE event frame following the standard format with
   * event type, JSON-encoded data, and double newline terminator.
   *
   * @param string $event
   *   The event type (e.g., 'request', 'response', 'error', 'done').
   * @param array $data
   *   The event data to be JSON-encoded.
   */
  public function emitEvent(string $event, array $data): void {
    echo "event: {$event}\n";
    echo "data: " . json_encode($data) . "\n\n";
    $this->flushOutput();
    $this->lastKeepAlive = time();
  }

  /**
   * Emits a keep-alive comment if interval has elapsed.
   *
   * Sends an SSE comment (`: keep-alive\n\n`) to keep the connection alive
   * during long-polling. Only emits if at least 3 seconds have passed since
   * the last keep-alive or event emission.
   */
  public function emitKeepAlive(): void {
    $now = time();
    if ($now - $this->lastKeepAlive >= 3) {
      echo ": keep-alive\n\n";
      $this->flushOutput();
      $this->lastKeepAlive = $now;
    }
  }

  /**
   * Checks if the client connection is still active.
   *
   * @return bool
   *   TRUE if connection is active, FALSE if client has disconnected.
   */
  public function shouldContinue(): bool {
    return !connection_aborted();
  }

  /**
   * Flushes output buffers to ensure immediate delivery.
   *
   * Handles both PHP output buffering and web server buffering. Required for
   * SSE to work correctly, as data must be sent immediately rather than being
   * buffered until script completion.
   */
  private function flushOutput(): void {
    // Flush PHP's output buffer if active.
    if (ob_get_level() > 0) {
      ob_flush();
    }
    // Flush web server buffer.
    flush();
  }

}
