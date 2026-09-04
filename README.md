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

**Breaking change**: MCP endpoint access is granted per server. Each MCP
server entity generates an `access <id> mcp server` permission (for
example `access default mcp server`); grant it to any role that should
reach that server's endpoint. The blanket `access mcp server` permission
no longer exists. `administer mcp server` implies endpoint access to
every server.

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
- **Configurable**: Server name, version, pagination, and session TTL via Drupal config

## Requirements

- Drupal 10.x or 11.x
- PHP 8.3 or higher
- Composer
- Drush 12.x or higher (for STDIO transport)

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

#### Configuration Example (Claude Desktop)

Add to your MCP client configuration (e.g., `~/Library/Application Support/Claude/claude_desktop_config.json`):

```json
{
  "mcpServers": {
    "drupal": {
      "command": "vendor/bin/drush",
      "args": ["mcp:server"],
      "cwd": "/path/to/your/drupal/site"
    }
  }
}
```

#### Manual Testing

You can test the STDIO server manually:

```bash
drush mcp:server
```

Or use the MCP Inspector:

```bash
npx @modelcontextprotocol/inspector vendor/bin/drush mcp:server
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

#### Multiple Servers

MCP servers are configuration entities (*Administration » Configuration »
Web services » MCP Servers*, `/admin/config/services/mcp-server`). Each
server has its own name, version, instructions, and pagination limit.

Every server declares a unique endpoint path and answers at
`/mcp/{path}` (the base path is overridable via the `mcp_server.base_path`
container parameter). The **default server** — chosen on the module's
*Settings* tab and stored in the `mcp_server.settings` `default_server`
key — answers at the base path `/mcp` instead; its own path is dormant
for as long as it holds that role. Disabled servers return 404. Sessions
are namespaced per server, so a session initialized against one server
cannot be resumed against another. The module installs a default server
out of the box; the STDIO transport (`drush mcp:server`) always runs the
default server.

Each server exposes **exactly the tools added to it** — discovered tool
plugins are not registered implicitly. Manage them on the server's *Tools*
tab: add discovered tool plugins, enable or disable them per server, and
configure per-server settings (tool plugins implementing
`PluginFormInterface` get their configuration form embedded in the tool
edit form). The same tool can be exposed by several servers with
different configuration.

## Creating MCP Tools

Core MCP tools are Drupal plugins: a class under `src/Plugin/Tool/` that
extends `ToolPluginBase`, carries the `#[Tool]` attribute, and implements
`execute()`. They are discovered automatically — no configuration entity or
admin step is required. See
[references/tools/index.md](references/tools/index.md) for the full contract.

### Example: A Custom Tool

<details>
<summary>Click to expand example code</summary>

```php
// In my_module/src/Plugin/Tool/SendEmail.php
namespace Drupal\my_module\Plugin\Tool;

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

Per-call authorization rides on the SDK's `Mcp\Event\RequestEvent`. Core
ships no auth-aware subscribers. Install the OAuth2 companion project for
OAuth2 scope enforcement, or write a custom subscriber that throws
`McpAuthorizationDeniedException` for other policies (role checks,
allowlists, API keys, mTLS). See
[references/auth/index.md](references/auth/index.md) for the contract
and examples.

## Troubleshooting

### Check if the module is enabled

```bash
drush pm:list --type=module --status=enabled | grep mcp_server
```

### View MCP server logs

```bash
drush watchdog:show --filter=mcp_server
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
