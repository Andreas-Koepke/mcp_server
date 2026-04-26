# Conventions

Cross-cutting conventions that apply to every plugin type in `mcp_server`.

## Derivative plugin ID separator: `.` instead of `:`

Drupal core encodes derivative plugin IDs as `base_plugin_id:derivative_id`.
The MCP `NameValidator` (`Mcp\Capability\Tool\NameValidator`) rejects `:` in
tool, prompt, and resource names. `mcp_server` exposes plugin IDs directly as
MCP wire names, so any deriver attached to an `mcp_server` plugin manager
producing a `:`-encoded ID would emit an invalid name. To prevent that,
`mcp_server` swaps the encoding to `.` at the discovery layer.

### Supporting code

- `Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator` —
  subclass of `ContainerDerivativeDiscoveryDecorator` that overrides
  `encodePluginId()` and `decodePluginId()` to use `.`.
- `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` — overrides
  `DefaultPluginManager::getDiscovery()` to wrap discovery in the dot
  decorator. Every `mcp_server` plugin manager `use`s this trait.
- `const DERIVATIVE_SEPARATOR = '.'` on every `*Base.php` plugin class —
  keeps `PluginBase::getBaseId()` / `getDerivativeId()` introspection in sync
  with the encoded ID.

### Adding a new plugin manager

The manager class must `use DotDerivativeSeparatorTrait;` (and must NOT
pre-assign `$this->discovery` in its constructor, or the trait's lazy
`getDiscovery()` will never run).

### Adding a new `*Base.php` plugin class under `src/Plugin/`

The class must declare:

```php
public const DERIVATIVE_SEPARATOR = '.';
```

### Test coverage

`tests/src/Unit/Plugin/PluginBaseDerivativeSeparatorTest.php` reflects on every
`*Base.php` under `src/Plugin/` and asserts the constant equals `'.'`. A new
base class added without the override fails CI.
`modules/mcp_server_tool_bridge/tests/src/Kernel/DerivativeSeparatorTest.php`
asserts that derivative IDs produced through real plugin discovery satisfy the
SDK's `NameValidator`.
