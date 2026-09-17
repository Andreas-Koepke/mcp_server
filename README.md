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
  - [Servers](#servers)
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
- **Configurable**: Server name, version, pagination, and session TTL via Drupal config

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

Serve a specific server instead of the resolved default:

```bash
drush mcp:server --server=authoring
```

List the tools a server exposes, after every registration gate, from the same
code path the server build uses. Use `--format=json` for scripts:

```bash
drush mcp:tools
drush mcp:tools --server=authoring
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
POST https://your-drupal-site.com/mcp/{server}
```

`/mcp` serves whichever server the resolver chain picks; out of the box that
is the `default` server. `/mcp/{server}` serves one server by machine name.
See [Servers](#servers).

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

### Servers

A server is an `mcp_server` config entity: a named tool set plus the name,
version, instructions, and pagination limit reported in the initialize
handshake. The module installs one, `default`, with `tools: null`, which
exposes every enabled tool plugin, so a fresh install answers at `/mcp` with
nothing to configure. The config file cannot say what that set is, so
`drush mcp:tools` prints the effective list for any server. Tool access is
part of that list and is evaluated for the acting account — under Drush that
is the anonymous user, so permission-gated tools an authenticated client
would see are absent from the listing
([#3585912](https://git.drupalcode.org/project/mcp_server/-/work_items/3585912) adds account selection).

Add a server to expose a subset of tools to a different audience:

```yaml
# config/sync/mcp_server.server.authoring.yml
id: authoring
label: 'Authoring'
server_version: '1.0.0'
server_instructions: 'Use these tools to draft and publish content.'
pagination_limit: 50
tools:
  - tool_api__create_article
  - tool_api__search_content
status: true
```

Every enabled server answers at `/mcp/{id}`. `/mcp` answers with the server
chosen by the resolver chain; core ships only `DefaultServerResolver`, which
reads `mcp_server.settings:default_server`. A resolver changes which server a
client lands on at `/mcp`. The one below says "editors should get the
authoring tool set rather than the site default". Tag it with
`mcp_server.server_resolver`:

```php
final class RoleServerResolver implements ServerResolverInterface {

  public function __construct(
    private readonly AccountProxyInterface $currentUser,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public function resolve(): ?McpServer {
    if (!$this->currentUser->hasRole('editor')) {
      return NULL;
    }
    return $this->entityTypeManager->getStorage('mcp_server')->load('authoring');
  }

}
```

```yaml
services:
  mymodule.server_resolver.role:
    class: Drupal\mymodule\Resolver\RoleServerResolver
    arguments: ['@current_user', '@entity_type.manager']
    tags:
      - { name: mcp_server.server_resolver, priority: 50 }
```

Higher priority runs first; the first enabled server wins.

Servers are profiles, not access boundaries. The resolver above picks a
better default for editors; it does not stop an editor, or anyone else with
`access mcp server`, from opening `/mcp/default` or `/mcp/authoring` directly.
Authorization belongs on the tools themselves, not on which server lists them.

Tool configuration lives on the tool, not the server: `mcp_server_tool_bridge`
keeps one config entity per Tool API tool, and a server only references tool
plugin IDs. Admin forms ship in the companion UI project.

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
