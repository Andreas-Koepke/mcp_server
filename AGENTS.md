# MCP Server Module - Agent Guidelines

## Build/Test Commands
- **Run all tests**: `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/`
- **Run single test**: `vendor/bin/phpunit --filter TestClassName web/modules/contrib/mcp_server/tests/`
- **Lint code**: `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
- **Static analysis**: `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
- **Clear cache**: `vendor/bin/drush cache:rebuild`

## Code Style (PHP 8.3+)
- **Strict types**: Always use `declare(strict_types=1);`
- **Classes**: Prefer `final` classes; use constructor property promotion with `readonly` where possible
- **Variables**: `snake_case` for locals/parameters, `lowerCamelCase` for class properties
- **Guard clauses**: Use early returns to reduce nesting; avoid deep conditionals
- **Array operations**: Use `array_filter()`, `array_map()`, `array_reduce()` over `foreach` with conditionals
- **Type hints**: Full type declarations; avoid `@var` comments (use conditionals for refinement)
- **Comments**: Explain _why_, not _what_ or _how_; 80-char limit in comments
- **Getters/Setters**: Avoid; use `public readonly` for read-only, `public` for read-write
- **Data objects**: Favor plain data objects over keyed arrays for better DX
- **Error handling**: Use specific exception classes; never suppress errors in production code
- **Testing**: Test business logic only, not framework features; green tests must mean working code
