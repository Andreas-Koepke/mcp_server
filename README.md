# MCP Server for Drupal

Drupal integration module for the [Model Context Protocol (MCP)](https://modelcontextprotocol.io/) using the official [mcp/sdk](https://github.com/modelcontextprotocol/php-sdk).

This module enables AI assistants (like Claude, ChatGPT, etc.) to interact with your Drupal site through MCP tools, resources, and prompts. It provides both STDIO (command-line) and HTTP transports for flexible integration.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
  - [STDIO Transport (Command-line)](#stdio-transport-command-line)
  - [HTTP Transport (Web-based)](#http-transport-web-based)
- [Creating MCP Tools](#creating-mcp-tools)
- [Backward compatibility](#backward-compatibility)
- [Troubleshooting](#troubleshooting)
- [Resources](#resources)
- [Contributing](#contributing)
- [License](#license)
- [Credits](#credits)

## Scope

`mcp_server` is the core runtime — the MCP protocol implementation, plugin
managers, and the HTTP/STDIO transports. It has no Drupal module
dependencies and requires only `php` and `mcp/sdk` at the Composer level.

Optional functionality ships as separate companion projects:

- **Admin UI** — prompt CRUD forms, resource plugin settings, and server
  settings pages.
- **Tool API bridge** — exposes any `drupal/tool` tool as an MCP tool.
- **OAuth2** — OAuth2 authentication and scope-based authorization.
- **Examples** — example resource template and completion provider plugins.

**Breaking change**: The `/mcp` endpoint now requires the
`access mcp server` permission (previously `access content`). Grant it
to any roles that need MCP endpoint access.

## Features

- **Dynamic Tool Discovery**: MCP tools are discovered via the
  `#[Tool]` attribute and plugin derivatives
- **Dual Transport Support**:
  - STDIO transport for command-line integration (via Drush)
  - HTTP transport for web-based communication
- **Extensible Plugin System**: Tools, prompts, resources, resource
  templates, and completion providers are all Drupal plugins
- **Drupal Service Integration**: Leverages Drupal's dependency injection container
- **Session Management**: Database-backed session storage for MCP server state
- **Configurable**: Server name, version, pagination, session TTL, and how long
  clients may cache resource reads via Drupal config

## Requirements

- Drupal 10.1 or higher, 11.x, or 12.x
- PHP 8.3 or higher
- Composer
- Drush 13 or higher (for STDIO transport)

## Installation

1. Install the module via Composer:

```bash
composer require drupal/mcp_server
```

2. Enable the module:

```bash
drush pm:enable mcp_server
```

3. Clear cache:

```bash
drush cache:rebuild
```

## Usage

### STDIO Transport (Command-line)

The STDIO transport allows AI assistants to communicate with your Drupal site via standard input/output streams.

The command takes one required argument: the user name or numeric ID the session runs as. An all-digit value is always read as an ID, so a user whose name is only digits must be given by ID. Tool calls evaluate permissions against that account. Pass `0` for an explicit anonymous session. This is executor attribution, not client authentication: anyone who can launch `drush` already has full access to the site, so the argument records which account acts rather than restricting who may connect. The MCP client never chooses the account.

Run `drush mcp:server` with no argument from a terminal to pick a user interactively. Under an MCP client the prompt is skipped and the missing argument is reported on STDERR before the handshake.

Restart the MCP server after you change permissions, MCP configuration, or content the session has already read. An MCP client such as Claude Code starts `drush mcp:server` once and keeps it running. The whole session runs as one Drupal request.

The server is built when the command starts. These stay fixed until the process exits:

- The tools the account may use. A tool the account loses access to stays listed and can still be called.
- The prompts and the resource list. A new prompt or resource doesn't show up, and a disabled prompt stays listed and can still be fetched.

The session also keeps the account's permissions and the entities it has loaded in memory. A change made in another process, such as the admin UI or another Drush command, doesn't reach what the session already holds. A resource may remain readable after its permission is revoked if the running session still uses the previous permissions. A tool call or resource read can return content as it was when the session first loaded it.

#### Configuration Example (Claude Desktop)

Add to your MCP client configuration (e.g., `~/Library/Application Support/Claude/claude_desktop_config.json`):

```json
{
  "mcpServers": {
    "drupal": {
      "command": "vendor/bin/drush",
      "args": ["mcp:server", "admin"],
      "cwd": "/path/to/your/drupal/site"
    }
  }
}
```

#### Manual Testing

You can test the STDIO server manually:

```bash
drush mcp:server admin
```

Or use the MCP Inspector:

```bash
npx @modelcontextprotocol/inspector vendor/bin/drush mcp:server admin
```

### HTTP Transport (Web-based)

The HTTP transport exposes an endpoint for MCP communication via HTTP POST requests.

#### Endpoint

```
POST https://your-drupal-site.com/mcp
```

#### Example Configuration

For web-based MCP clients, configure them to use:

```json
{
  "mcpServers": {
    "drupal-http": {
      "url": "https://your-drupal-site.com/mcp",
      "transport": "http"
    }
  }
}
```

## Creating MCP Tools

Core MCP tools are Drupal plugins: a class under `src/Plugin/mcp_server/Tool/` that
extends `ToolPluginBase`, carries the `#[Tool]` attribute, and implements
`execute()`. They are discovered automatically — no configuration entity or
admin step is required. See
[.ai/kenkeep/nodes/tools/map-tool-plugin-interface-and-base.md](.ai/kenkeep/nodes/tools/map-tool-plugin-interface-and-base.md)
for the full contract.

### Example: A Custom Tool

<details>
<summary>Click to expand example code</summary>

```php
// In my_module/src/Plugin/mcp_server/Tool/SendEmail.php
namespace Drupal\my_module\Plugin\mcp_server\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Plugin\ToolPluginBase;
use Mcp\Server\ClientGateway;

#[Tool(
  id: 'send_email',
  label: new TranslatableMarkup('Send Email'),
  description: new TranslatableMarkup('Sends an email to a recipient.'),
  inputSchema: [
    'type' => 'object',
    'properties' => [
      'to' => ['type' => 'string', 'description' => 'Recipient address.'],
      'subject' => ['type' => 'string'],
      'body' => ['type' => 'string'],
    ],
    'required' => ['to', 'subject', 'body'],
  ],
)]
final class SendEmail extends ToolPluginBase {

  public function execute(array $arguments, ClientGateway $gateway): mixed {
    // Send email logic using $arguments['to'], etc.
    return ['success' => TRUE, 'message' => 'Email sent successfully'];
  }

}
```

The tool is discovered on cache rebuild and is immediately available to MCP
clients via `tools/list` and `tools/call`.

</details>

To expose existing [Tool API module](https://www.drupal.org/project/tool)
tools as MCP tools without writing `#[Tool]` plugins, install the separate
Tool API bridge companion project. Core `mcp_server` has no dependency on
`drupal/tool`.

### Authorization

Per-call authorization runs in the PSR-15 transport middleware stack. Core
ships no auth-aware middleware. Install the OAuth2 companion project for
OAuth2 scope enforcement, or tag your own middleware with
`mcp_server.transport_middleware` for other policies (role checks,
allowlists, API keys, mTLS). See
[.ai/kenkeep/nodes/auth/map-tool-authorization-extension-point.md](.ai/kenkeep/nodes/auth/map-tool-authorization-extension-point.md)
for how the stack runs ahead of SDK dispatch.

## Backward compatibility

From 2.0.0, mcp_server follows semantic versioning for the API it owns. Minor
and patch releases don't break it.

The public API is:

- The `#[Tool]`, `#[ResourceProvider]`, `#[ResourceTemplateProvider]`,
  `#[ArgumentCompletionProvider]`, and `#[Notification]` attributes, with
  their plugin interfaces, base classes, and `*Definition` classes.
- The `plugin.manager.mcp_server.*` services and their manager classes.
- The `mcp_server.server.factory` service and the `mcp_server.server` service
  it builds. `McpServerFactory::create()` builds the server; `addDiscovery()`
  registers SDK-attribute capability directories from a service provider.
- `ClientGatewayAwareInterface` and `WireSafeDerivativeDiscoveryDecorator`.
- `McpAuthorizationDeniedException`, deprecated in 2.0.0-beta6 and removed in
  3.0.0. Return a 401 or 403 response from a transport middleware instead.
- The `McpPromptConfig` config entity and `CacheableResourceContent`.
- The `mcp_server.transport_middleware` service tag and
  `hook_mcp_server_instructions_alter()`.
- The config schema, the `mcp_server.handle` route, the `access mcp server`
  and `access mcp server prompts` permissions, and the `mcp_server.base_path`
  and `mcp_server.log_payloads` container parameters.

Constructors aren't API, including those of the plugin base classes, so a
minor release can add a constructor argument. To give a plugin more
services, override `create()`, call `parent::create()`, and set them on the
returned instance instead of overriding `__construct()`.

Classes marked `@internal` are not API. Most of them adapt `mcp/sdk`
internals and change whenever the SDK does. Controllers, event subscribers,
and the other classes Drupal core's
[BC policy](https://www.drupal.org/about/core/policies/core-change-policies/bc-policy)
treats as internal aren't API either. Neither is the Drush command class;
the `mcp:server` command and its argument are.

### mcp/sdk

Types from `mcp/sdk`, such as `ClientGateway`, `CallToolResult`, and
`Mcp\Event\RequestEvent`, follow the SDK's
[own policy](https://github.com/modelcontextprotocol/php-sdk/blob/main/docs/deprecation-policy.md).
Before 1.0, the SDK can break its API in any minor release. So
`composer.json` lists each supported SDK minor, a new SDK minor only arrives
in an mcp_server minor release, and those release notes list what it breaks.
Patch releases never change the supported SDK range.

## Troubleshooting

### Check if the module is enabled

```bash
drush pm:list --type=module --status=enabled | grep mcp_server
```

### View MCP server logs

```bash
drush watchdog:show --filter=mcp_server
```

The log names each JSON-RPC method but leaves out tool arguments, tool
results, and other request payloads, which can hold content a site would not
otherwise log. To log them in full while debugging, set the
`mcp_server.log_payloads` parameter in your site's `services.yml`, for example
`development.services.yml`:

```yaml
parameters:
  mcp_server.log_payloads: true
```

### Test MCP capabilities discovery

```bash
drush eval "print_r(\Drupal::service('mcp_server.server'));"
```

### Clear cache after adding new MCP capabilities

```bash
drush cache:rebuild
```

## Resources

- [Model Context Protocol Documentation](https://modelcontextprotocol.io)
- [MCP PHP SDK](https://github.com/modelcontextprotocol/php-sdk)
- [MCP Specification](https://spec.modelcontextprotocol.io)
- [Symfony MCP Bundle](https://github.com/symfony/mcp-bundle)

## Contributing

Contributions are welcome! Please submit issues and pull requests on the module's issue queue.

## License

This project is licensed under GPL-2.0-or-later.

## Credits

This module integrates the official [MCP PHP SDK](https://github.com/modelcontextprotocol/php-sdk), which is a collaboration between the PHP Foundation and the Symfony project.

Inspired by the [Symfony MCP Bundle](https://github.com/symfony/mcp-bundle).
