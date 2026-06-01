<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Logger;

use Drupal\Core\Utility\Error;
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
 */
final class McpContextLogger implements LoggerInterface {

  use LoggerTrait;

  public function __construct(
    private readonly LoggerInterface $inner,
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

}
