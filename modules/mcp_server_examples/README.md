# MCP Server Examples

This module provides example plugins for the Model Context Protocol (MCP) server
integration. These plugins were extracted from the core `mcp_server` module to
keep the core protocol implementation clean while providing reference
implementations for common Drupal-MCP integration patterns.

## Installation

Enable the module using Drush:

```bash
drush en mcp_server_examples
```

## Included Plugins

### Tools

Enabling this module ships two tool plugins that demonstrate the
`#[Tool]` attribute and `ToolPluginBase` contract from `mcp_server`.

- **EchoTool** (`echo`): Echoes back an input `message` with an optional
  `prefix`. Useful as a minimal "hello world" for clients.
- **ContentLookupTool** (`content_lookup`): Loads a node by ID and
  returns its title and body text. Enforces the `access content`
  permission and honors per-node view access.

### Resource Templates

- **ContentEntityResourceTemplate** (`content_entity`): Exposes Drupal content
  entities (Nodes, Users, Taxonomy Terms, etc.) as MCP resources. It uses
  JSON:API serialization to provide a structured representation of the entities.
  - **URI Pattern**: `drupal://entity/{entity_type}/{entity_id}`
  - **Example**: `drupal://entity/node/1`

The `content_entity` resource template is enabled automatically on
module install via `config/install/mcp_server.resource_template_providers.yml`.

### Resource Providers

- **ContentTypeListResource** (`content_type_list`): Exposes a single concrete
  MCP resource at `drupal://content-types` returning a JSON list of
  `{id, label, description}` for every node content type defined on the site.
  Requires the `access content` permission.

The `content_type_list` resource provider is enabled automatically on module
install via `config/install/mcp_server.resource_providers.yml`.

### Prompt Argument Completion Providers

These providers help AI assistants by providing autocomplete suggestions for
prompt arguments.

- **EntityQueryCompletionProvider** (`entity_query`): Provides autocomplete
  suggestions by querying Drupal entities. It can be configured to filter by
  entity type and bundle.
- **StaticListCompletionProvider** (`static_list`): Provides autocomplete
  suggestions from a static, hardcoded list of values defined in the plugin
  configuration.

### Prompt Configurations

Eight example prompt configurations ship via `config/install/` and
are visible in `prompts/list` immediately after module install. They
demonstrate text/image/audio/resource message templates, argument
definitions, and chained completion providers.

## Usage

Once enabled, these plugins can be configured through the MCP Server UI
(`mcp_server_ui` module) at:
- **Resource Templates**: `/admin/config/services/mcp-server/resource-templates`
- **Resources**: `/admin/config/services/mcp-server/resources`
- **Prompts**: When editing a prompt argument's completion settings.
