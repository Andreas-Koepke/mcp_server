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
- [Creating MCP Capabilities](#creating-mcp-capabilities)
- [Tool API Integration](#tool-api-integration)
- [Configuration](#configuration)
- [Architecture](#architecture)
- [Security Considerations](#security-considerations)
- [Troubleshooting](#troubleshooting)
- [Resources](#resources)
- [Contributing](#contributing)
- [License](#license)
- [Credits](#credits)


## Features

- **Dynamic Tool Discovery**: MCP tools are provided dynamically from configuration entities
- **Tool API Integration**: Expose any Tool API tool as an MCP tool without code changes
- **Dual Transport Support**:
  - STDIO transport for command-line integration (via Drush)
  - HTTP transport for web-based communication
- **Admin UI**: Full CRUD interface for managing MCP tool configurations
- **Drupal Service Integration**: Leverages Drupal's dependency injection container
- **Session Management**: File-based session storage for MCP server state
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

MCP tools are created by exposing Tool API tools through configuration entities. This approach allows you to enable/disable tools and customize their metadata without modifying code.

**Important**: The mcp_server module uses dynamic discovery based on configuration entities. Tools are NOT created using PHP attributes. Instead, all MCP tools come from the Tool API module and are configured through the admin UI.

### Workflow

1. **Create a Tool API Tool** in your custom module (see [Tool API documentation](https://www.drupal.org/project/tool))
2. **Navigate to the admin UI** at `/admin/config/services/mcp-server/tools`
3. **Add an MCP Tool Configuration** that references your Tool API tool
4. **Customize** the MCP name and description for AI context
5. **Enable** the configuration to expose the tool to AI assistants

For detailed instructions, see the [Tool API Integration](#tool-api-integration) section below.

## Tool API Integration

The MCP Server module integrates with the [Tool API module](https://www.drupal.org/project/tool) to expose any Tool API tool as an MCP tool without requiring code modifications.

### Prerequisites

The Tool API module is a required dependency and will be installed automatically with mcp_server.

### Creating MCP Tool Configurations

Tool API tools are exposed to MCP via configuration entities. You can manage these through the admin UI or configuration management.

#### Via Admin UI

1. Navigate to `/admin/config/services/mcp-server/tools`
2. Click "Add MCP Tool Configuration"
3. Enter a label and machine name
4. Select a Tool API tool ID (autocomplete will suggest available tools)
5. Optionally override the MCP tool name and description
6. Ensure "Enabled" is checked
7. Save

#### Via Configuration

Create a config file in `config/sync/`:

```yaml
# config/sync/mcp_server.mcp_tool_config.example.yml
langcode: en
status: true
id: example
label: 'Example Tool'
tool_id: 'module_name:tool_name'
mcp_name: 'custom_name'
description: 'Custom description for AI context'
authentication_mode: required  # or 'disabled'
scopes:
  - 'example:scope'
```

Then import:

```bash
drush config:import
drush cache:rebuild
```

### Authentication Modes

Each MCP tool configuration supports two authentication modes:

- **`required`**: OAuth2 Bearer token must be present with all specified scopes. Requests without valid authentication receive HTTP 401. Requests with insufficient scopes receive HTTP 403.
- **`disabled`**: No authentication checks performed. Tool executes for all requests.

Use `required` for tools that modify data or access sensitive information. Use `disabled` only for public, read-only tools with no security concerns.

### Example: Exposing a Custom Tool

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

### Managing Tools

- **Enable/Disable**: Use the status field to control MCP exposure without deleting configs
- **Override Metadata**: Customize the tool name and description for AI context
- **Bulk Management**: Import/export configs via configuration management

### Security Considerations

- MCP tool configurations respect Tool API's own access controls
- Use the "Administer MCP tool configurations" permission to control who can expose tools
- Review which tools are appropriate for AI assistant access before enabling
- Be cautious with destructive operations (data modification, deletion, etc.)

## Configuration

Configuration can be managed at:

```
admin/config/services/mcp-server
```

Or via configuration management:

Edit `config/sync/mcp_server.settings.yml`:

```yaml
server_name: 'Drupal MCP Server'
server_version: '1.0.0'
pagination_limit: 50
session_ttl: 3600
```

**Available Settings:**
- `server_name`: Server name shown to AI assistants (default: 'Drupal MCP Server')
- `server_version`: Server version string (default: '1.0.0')
- `pagination_limit`: Maximum items in paginated responses, 1-1000 (default: 50)
- `session_ttl`: Session time-to-live in seconds (default: 3600)

Then import:

```bash
drush config:import
drush cache:rebuild
```

## Architecture

The module uses a configuration-driven architecture for dynamic tool discovery:

1. **Service Provider** (`McpServerServiceProvider`): Injects the MCP Bridge Service into the server builder
2. **Server Builder**: Configures the MCP server with session storage, logging, and pagination
3. **Transport Handlers**:
   - Drush command for STDIO
   - Controller for HTTP
4. **Dynamic Tool Discovery**: Tools are discovered from configuration entities (McpToolConfig) at runtime
5. **Tool API Integration**: McpBridgeService connects Tool API tools with MCP protocol via configuration entities

### MCP Bridge Service

The `mcp_server.bridge` service provides integration between Drupal's Tool API and MCP tool configurations:

```php
// Get the bridge service
$bridge = \Drupal::service('mcp_server.bridge');

// Get all enabled MCP tools
$enabled_tools = $bridge->getEnabledTools();

// Get a specific tool
$tool = $bridge->getMcpTool('my_tool_name');

// Execute a tool
$result = $bridge->executeMcpTool('my_tool_name', ['param' => 'value']);

// Check if a tool is enabled
$is_enabled = $bridge->isToolEnabled('my_tool_name');

// Get available Tool API tools for configuration
$available_tools = $bridge->getAvailableToolApiTools();
```

The bridge service allows you to:
- Discover and list all enabled MCP tools
- Get tool definitions with configuration overrides applied
- Execute tools by their MCP names
- Map between Tool API IDs and MCP tool names

## Security Considerations

- The HTTP endpoint (`/_mcp`) requires the "access content" permission by default
- **IMPORTANT**: For production deployments, create a custom permission to restrict MCP server access
- Implement additional authentication mechanisms (API keys, OAuth, etc.) for production use
- Review and audit which MCP capabilities are exposed to AI assistants
- Session data is stored in the kernel cache directory (configurable)
- All MCP requests are logged via Drupal's logger service
- Consider using HTTPS for all HTTP transport communications
- Validate and sanitize all data in custom MCP tools and resources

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
