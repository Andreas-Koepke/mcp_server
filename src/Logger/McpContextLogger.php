<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Logger;

use Drupal\Core\Utility\Error;
use Mcp\Schema\JsonRpc\Error as JsonRpcError;
use Mcp\Schema\JsonRpc\HasMethodInterface;
use Mcp\Schema\JsonRpc\Response;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerTrait;

/**
 * Decorates a PSR-3 logger to surface all context values in Drupal logs.
 *
 * Drupal's LoggerChannel only preserves context values referenced as
 * placeholders in the message string. This decorator appends any unreferenced
 * scalar context values as @placeholder suffixes so they survive into
 * watchdog and other log backends.
 *
 * The decorator surfaces context for both PSR-3 `{key}` callers and
 * Drupal-native `@key`/`%key`/`:key` callers. It skips any key already
 * referenced in either style, since the backend already preserves those
 * values and re-appending a suffix would duplicate and garble the message.
 *
 * The key="@mcp_key" suffix format is intentional and load-bearing: dblog
 * and other backends only store context values that appear as placeholders
 * in the message string, so the suffixes are the mechanism that forces
 * them to be retained.
 *
 * Tool arguments, tool results, and the JSON-RPC messages that carry them
 * can hold content a site would not otherwise log, so payloads stay out of
 * the log by default (#3585937). A JSON-RPC message is reduced to its method
 * or ID, the SDK's raw input is dropped, and so is any other array or object.
 * Set the mcp_server.log_payloads container parameter to TRUE to log them in
 * full while debugging.
 *
 * @internal
 */
final class McpContextLogger implements LoggerInterface {

  use LoggerTrait;

  /**
   * Context key the SDK uses for the raw JSON-RPC input.
   */
  private const RAW_INPUT_KEY = 'message';

  public function __construct(
    private readonly LoggerInterface $inner,
    private readonly bool $logPayloads = FALSE,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function log($level, \Stringable|string $message, array $context = []): void {
    $message = (string) $message;
    $suffixes = [];

    foreach ($context as $key => $value) {
      if (!\is_string($key) || $key === '') {
        continue;
      }
      // Skip keys the message already references, in either PSR-3 ({key}) or
      // Drupal-native (@key/%key/:key) form. The backend already preserves
      // these, so appending a suffix would duplicate and garble the rendered
      // message.
      $is_drupal_placeholder = \strlen($key) > 1
        && \in_array($key[0], ['@', '%', ':'], TRUE);
      if (str_contains($message, '{' . $key . '}')
        || ($is_drupal_placeholder && str_contains($message, $key))) {
        continue;
      }

      if (!$this->logPayloads) {
        $value = $this->withoutPayload($key, $value);
        // Backends such as Monolog can store the whole context, not only the
        // placeholders the message references, so the payload leaves the
        // context as well.
        if ($value === NULL) {
          unset($context[$key]);
          continue;
        }
        $context[$key] = $value;
      }

      $placeholder = '@mcp_' . $key;

      if ($key === 'exception' && $value instanceof \Throwable) {
        $decoded = Error::decodeException($value);
        // Backtrace is a raw array; only the string form is loggable.
        unset($decoded['backtrace'], $decoded['severity_level']);
        foreach ($decoded as $decoded_key => $decoded_value) {
          $clean_key = 'exception_' . ltrim($decoded_key, '@%');
          $mcp_placeholder = '@mcp_' . $clean_key;
          $suffixes[] = $clean_key . '="' . $mcp_placeholder . '"';
          $context[$mcp_placeholder] = (string) $decoded_value;
        }
        continue;
      }

      if (\is_scalar($value) || $value instanceof \Stringable) {
        $suffixes[] = $key . '="' . $placeholder . '"';
        $context[$placeholder] = (string) $value;
      }
      elseif ($value instanceof \UnitEnum) {
        $suffixes[] = $key . '="' . $placeholder . '"';
        $context[$placeholder] = $value->name;
      }
      elseif (\is_array($value) || \is_object($value)) {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($encoded !== FALSE) {
          $suffixes[] = $key . '="' . $placeholder . '"';
          $context[$placeholder] = \strlen($encoded) > 2000 ? \substr($encoded, 0, 2000) . '...' : $encoded;
        }
      }
    }

    if ($suffixes !== []) {
      $message .= ' ' . implode(' ', $suffixes);
    }

    $this->inner->log($level, $message, $context);
  }

  /**
   * Reduces a context value to what is safe to log by default.
   *
   * Arrays and objects are dropped rather than matched against a list of
   * payload keys, so a payload the SDK logs under a new key stays out too.
   *
   * @param string $key
   *   The context key.
   * @param mixed $value
   *   The context value.
   *
   * @return mixed
   *   The value to log, or NULL to leave the key out.
   */
  private function withoutPayload(string $key, mixed $value): mixed {
    if ($value instanceof HasMethodInterface) {
      return $value::getMethod();
    }
    if ($value instanceof Response || $value instanceof JsonRpcError) {
      return $value->getId();
    }
    if ($key === self::RAW_INPUT_KEY || \is_array($value)) {
      return NULL;
    }
    if (\is_object($value)
      && !$value instanceof \Throwable
      && !$value instanceof \Stringable
      && !$value instanceof \UnitEnum) {
      return NULL;
    }
    return $value;
  }

}
