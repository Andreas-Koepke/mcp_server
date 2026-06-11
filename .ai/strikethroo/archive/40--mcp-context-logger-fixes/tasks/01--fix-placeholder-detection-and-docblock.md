---
id: 1
group: "context-logger-fix"
dependencies: []
status: "completed"
created: 2026-06-01
skills:
  - php
  - drupal-backend
---
# Fix Drupal-native placeholder detection and document input contract

## Objective
Make `McpContextLogger`'s "already referenced" guard recognise Drupal-native
`@key`/`%key`/`:key` placeholders (not only PSR-3 `{key}`), so that context keys
which already carry a sigil and appear literally in the message are skipped
instead of re-appended. Also extend the class docblock to document the supported
placeholder styles and the load-bearing suffix format.

## Skills Required
- `php`: Modify the matching logic in the decorator's `log()` method.
- `drupal-backend`: Understand Drupal placeholder sigils (`@`/`%`/`:`) and how
  dblog/`LogMessageParser` consume them.

## Acceptance Criteria
- [ ] In `src/Logger/McpContextLogger.php`, the per-key guard skips a key when
      it is already referenced in the message in either form: PSR-3 `{key}` for
      sigil-less keys, OR literal presence for keys whose name begins with a
      Drupal sigil (`@`, `%`, `:`).
- [ ] Sigil-less SDK keys not present as `{key}` continue to produce
      `key="@mcp_key"` suffixes (behaviour unchanged).
- [ ] No new false positives: a sigil-bearing key is only skipped when its exact
      placeholder token appears in the message, not merely as an unrelated
      substring.
- [ ] Class docblock states: (1) the decorator surfaces context for both PSR-3
      `{key}` and Drupal `@key`/`%key`/`:key` callers and skips keys already
      referenced in either style; (2) the `key="@mcp_key"` suffix format is
      load-bearing for dblog and must not be removed.
- [ ] No change to scalar/enum/`\Throwable`/array/object value handling; complex
      values are still logged unconditionally.

## Technical Requirements
- File: `src/Logger/McpContextLogger.php`.
- Strict types preserved; class remains `final`.
- The existing PSR-3 check is `str_contains($message, '{' . $key . '}')`.
- Drupal placeholder sigils are the first character of the key: `@`, `%`, `:`.

## Input Dependencies
None.

## Output Artifacts
- Patched `src/Logger/McpContextLogger.php` (logic + docblock) consumed by the
  test task (task 2).

## Implementation Notes
<details>
<summary>Detailed guidance</summary>

The defect: the factory logs with Drupal-native placeholders, e.g. message
`'MCP Server build failed: @message | @trace'` and context
`['@message' => 'Boom', '@trace' => '#0 /x.php(1)']`. The current guard only
checks `{@message}`, which is not present, so it appends a suffix and the keys
get rendered twice plus malformed `value="value"` artifacts.

Change the guard so a key is considered already-referenced when EITHER:
1. `str_contains($message, '{' . $key . '}')` — sigil-less PSR-3 key, OR
2. the key's first character is one of `@`, `%`, `:` AND
   `str_contains($message, $key)` — the literal Drupal placeholder token is
   present in the message.

Concretely, replace the current guard block:

```php
if (str_contains($message, '{' . $key . '}')) {
  continue;
}
```

with something equivalent to:

```php
// Skip keys the message already references, in either PSR-3 ({key}) or
// Drupal-native (@key/%key/:key) form. The backend already preserves these,
// so appending a suffix would duplicate and garble the rendered message.
$is_drupal_placeholder = \strlen($key) > 1
  && \in_array($key[0], ['@', '%', ':'], TRUE);
if (str_contains($message, '{' . $key . '}')
  || ($is_drupal_placeholder && str_contains($message, $key))) {
  continue;
}
```

Rationale for the `$key[0]` sigil check: it prevents false positives where a
sigil-less SDK key name (e.g. `method`) happens to be a substring of the message
— only keys that already are Drupal placeholder tokens are matched by literal
presence. The SDK's keys are sigil-less and not present as `{key}`, so they
still flow to the suffix logic (unchanged).

Note: `$key` is already guaranteed to be a non-empty string by the existing
`!\is_string($key) || $key === ''` guard above, so `$key[0]` is safe; the
`\strlen($key) > 1` keeps a bare `@`/`%`/`:` from matching trivially.

Docblock: extend the existing class docblock (currently mentions LoggerChannel
and the load-bearing suffix) to add a sentence that the decorator recognises
both PSR-3 `{key}` and Drupal `@key`/`%key`/`:key` references and skips any key
already referenced in either style. Keep/retain the existing load-bearing
suffix paragraph.

Match surrounding code style: `snake_case` locals, guard clauses, 80-char
comment limit, `declare(strict_types=1);` already present.
</details>
