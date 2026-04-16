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

## Modules

- **`mcp_server`**: Runtime module — HTTP transport at `/_mcp`, STDIO
  via Drush, prompt/resource config entities, plugin managers. No admin
  UI. No dependency on `drupal/tool`.
- **`mcp_server_tool_bridge`**: Incubating sub-module that exposes
  `drupal/tool` tools as MCP tools. Owns the `McpToolConfig` config
  entity, the `ToolApi` tool plugin + deriver, and the admin UI for
  tool configurations. Planned to move to its own drupal.org project
  once the contract stabilises.
- **`mcp_server_ui`**: Admin interface — prompt CRUD forms, resource
  plugin settings, server settings form. Enable this sub-module for
  admin pages. Follows the `views`/`views_ui` precedent.
- **`mcp_server_oauth`**: Opt-in OAuth2 scope-based authorization for
  MCP tools. Subscribes to `McpAuthorizeCallEvent`, adds the `oauth2`
  provider to the `/_mcp` route, and enriches the RFC 9728 Protected
  Resource Metadata response with MCP scopes. Requires
  `drupal/simple_oauth` and `e0ipso/simple_oauth_21`. See
  [modules/mcp_server_oauth/README.md](modules/mcp_server_oauth/README.md).

**Breaking change**: The `/_mcp` endpoint now requires the
`access mcp server` permission (previously `access content`). Grant it
to any roles that need MCP endpoint access.

## Features

- **Dynamic Tool Discovery**: MCP tools are discovered via the
  `#[Tool]` attribute and plugin derivatives
- **Tool API Integration**: Enable `mcp_server_tool_bridge` to expose
  any `drupal/tool` tool as an MCP tool without code changes
- **Dual Transport Support**:
  - STDIO transport for command-line integration (via Drush)
  - HTTP transport for web-based communication
- **Admin UI**: Tool, prompt, and resource CRUD interfaces provided by
  the `mcp_server_ui` and `mcp_server_tool_bridge` sub-modules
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
POST https://your-drupal-site.com/_mcp
```

#### Example Configuration

For web-based MCP clients, configure them to use:

```json
{
  "mcpServers": {
    "drupal-http": {
      "url": "https://your-drupal-site.com/_mcp",
      "transport": "http"
    }
  }
}
```

## Creating MCP Tools

MCP tools come from the `mcp_server_tool_bridge` sub-module, which bridges
[Tool API module](https://www.drupal.org/project/tool) tools into MCP. Install
and enable the bridge alongside `mcp_server`:

```bash
composer require drupal/tool
drush pm:enable mcp_server_tool_bridge
```

Core `mcp_server` has no dependency on `drupal/tool`; disable the bridge if
you prefer to publish tools through your own `#[Tool]` plugin implementations.

### Workflow

1. **Create a Tool API Tool** in your custom module (see [Tool API documentation](https://www.drupal.org/project/tool))
2. **Navigate to the admin UI** at `/admin/config/services/mcp-server/tools`
3. **Add an MCP Tool Configuration**:
   - Enter a label and machine name
   - Select a Tool API tool ID (autocomplete will suggest available tools)
   - Optionally override the MCP tool name and description
   - Ensure "Enabled" is checked
   - Save
4. **The tool is now available** to AI assistants via MCP protocol

### Authorization

All per-call authorization flows through `McpAuthorizeCallEvent`. Core
ships no OAuth-aware subscribers. Install the optional
`mcp_server_oauth` sub-module for OAuth2 scope enforcement, or write a
custom `McpAuthorizeCallEvent` subscriber for other policies (role
checks, allowlists, API keys, mTLS). See
[references/auth/index.md](references/auth/index.md) for the contract
and examples.

### Example: Exposing a Custom Tool

<details>
<summary>Click to expand example code</summary>

If you have a Tool API tool defined in your custom module:

```php
// In my_module/src/Plugin/Tool/SendEmail.php
#[Tool(
  id: 'my_module:send_email',
  label: 'Send Email',
  description: 'Sends an email to a specified recipient'
)]
class SendEmail {

  public function buildInputDefinitions(): array {
    return [
      'to' => InputDefinition::create('email')
        ->setLabel('Recipient')
        ->setDescription('Email address of the recipient')
        ->setRequired(TRUE),
      'subject' => InputDefinition::create('string')
        ->setLabel('Subject')
        ->setRequired(TRUE),
      'body' => InputDefinition::create('string')
        ->setLabel('Body')
        ->setRequired(TRUE),
    ];
  }

  protected function doExecute(): void {
    $to = $this->getInputValue('to');
    $subject = $this->getInputValue('subject');
    $body = $this->getInputValue('body');

    // Send email logic...

    $this->setResultStatus(TRUE);
    $this->setResultMessage('Email sent successfully');
  }
}
```

Create an MCP configuration to expose it:

1. Admin UI: Add config with tool_id = `my_module:send_email`
2. The tool will now be available to MCP clients as an MCP tool
3. AI assistants can discover and call it via the MCP protocol

</details>

### Schema Conversion

Tool API's InputDefinition types are automatically converted to MCP JSON Schema:

- `string` → `string`
- `integer` → `integer`
- `float` → `number`
- `boolean` → `boolean`
- `email` → `string`
- `uri` → `string`
- `entity:*` / `entity_reference:*` → `string` (entity ID)
- `list` → `array`
- `map` → `object`

Constraints are also converted:

- Length constraints → `minLength`, `maxLength`
- Range constraints → `minimum`, `maximum`
- Regex patterns → `pattern`
- Allowed values → `enum`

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
