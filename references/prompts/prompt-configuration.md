# Prompt Configuration

How prompts are defined and managed via admin UI.

`McpPromptConfig` (`src/Entity/McpPromptConfig.php`) is a config entity defining an MCP
prompt with arguments and message templates.

## Fields

| Field | Type | Purpose |
|-------|------|---------|
| `id` | string | Machine name |
| `label` | string | Human-readable label |
| `title` | ?string | Optional prompt title |
| `description` | ?string | Optional description |
| `arguments` | array | Argument definitions |
| `messages` | array | Message templates |
| `status` | bool | Enabled/disabled |

## Argument structure

Each argument has: `label`, `machine_name`, `description`, `required` (bool), and optional
`completion_providers` (array of `{plugin_id, configuration}`).

## Message structure

Each message has `role` (`user` or `assistant`) and `content` (array of typed items).
Content item types:
- `text` — has `text` field
- `image` — has `data` (base64) and `mimeType`
- `audio` — has `data` (base64) and `mimeType`
- `resource` — has `resource.uri`, `resource.mimeType`, `resource.text`

## Admin UI

Provided by the `mcp_server_ui` sub-module. Routes under
`/admin/config/services/mcp-server/prompts`. Form:
`Drupal\mcp_server_ui\Form\McpPromptConfigForm`
(`modules/mcp_server_ui/src/Form/McpPromptConfigForm.php`). List builder:
`Drupal\mcp_server_ui\McpPromptConfigListBuilder`. Permission:
`administer mcp prompt configurations`.
