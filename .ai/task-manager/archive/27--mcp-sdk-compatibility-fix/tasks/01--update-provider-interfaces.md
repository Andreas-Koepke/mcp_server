---
id: 1
group: "sdk-compatibility"
dependencies: []
status: "completed"
created: 2025-12-05
skills:
  - php
  - drupal-backend
---
# Update Dynamic Provider Method Signatures for SDK Compatibility

## Objective
Remove the `ClientGateway` parameter from all dynamic provider interface implementations to match the updated MCP SDK interface contracts.

## Skills Required
PHP 8.3+ interface implementation expertise

## Acceptance Criteria
- [ ] `DrupalToolProvider::executeTool()` takes 2 parameters (no `$client`)
- [ ] `DrupalPromptProvider::getPrompt()` takes 2 parameters (no `$client`)
- [ ] `DrupalResourceProvider::readResource()` takes 1 parameter (no `$client`)
- [ ] `DrupalResourceTemplateProvider::readResource()` takes 2 parameters (no `$client`)
- [ ] `AuthorizingToolProvider::executeTool()` takes 2 parameters (no `$client`)
- [ ] All internal calls to these methods are updated accordingly
- [ ] PHPStan analysis passes with 0 errors
- [ ] All existing tests pass

## Technical Requirements

### SDK Interface Changes
The MCP SDK removed `ClientGateway` from dynamic provider method signatures:

| Interface | Method | Old Signature | New Signature |
|-----------|--------|---------------|---------------|
| `DynamicToolProviderInterface` | `executeTool` | `(string $toolName, array $arguments, ?ClientGateway $client)` | `(string $toolName, array $arguments)` |
| `DynamicPromptProviderInterface` | `getPrompt` | `(string $promptName, array $arguments, ?ClientGateway $client)` | `(string $promptName, array $arguments)` |
| `DynamicResourceProviderInterface` | `readResource` | `(string $uri, ?ClientGateway $client)` | `(string $uri)` |
| `DynamicResourceTemplateProviderInterface` | `readResource` | `(string $uriTemplate, string $uri, ?ClientGateway $client)` | `(string $uriTemplate, string $uri)` |

## Input Dependencies
None - this is an independent compatibility fix

## Output Artifacts
- Updated provider classes with correct method signatures
- Clean PHPStan report

## Implementation Notes

<details>
<summary>Step-by-step implementation guide</summary>

### 1. Update DrupalToolProvider (src/Capability/Provider/DrupalToolProvider.php)

**Line 56-60**: Change method signature from:
```php
public function executeTool(
  string $toolName,
  array $arguments,
  ?ClientGateway $client,
): mixed {
```
To:
```php
public function executeTool(
  string $toolName,
  array $arguments,
): mixed {
```

**Line 62**: Update internal call from:
```php
return $this->bridge->executeMcpTool($toolName, $arguments, $client);
```
To:
```php
return $this->bridge->executeMcpTool($toolName, $arguments);
```

**Remove unused import**: Line 10 - `use Mcp\Server\ClientGateway;`

### 2. Update DrupalPromptProvider (src/Capability/Provider/DrupalPromptProvider.php)

**Line 72-76**: Change method signature from:
```php
public function getPrompt(
  string $promptName,
  array $arguments,
  ?ClientGateway $client,
): mixed {
```
To:
```php
public function getPrompt(
  string $promptName,
  array $arguments,
): mixed {
```

**Remove unused import**: Line 21 - `use Mcp\Server\ClientGateway;`

### 3. Update DrupalResourceProvider (src/Capability/Provider/DrupalResourceProvider.php)

**Line 68-71**: Change method signature from:
```php
public function readResource(
  string $uri,
  ?ClientGateway $client,
): mixed {
```
To:
```php
public function readResource(
  string $uri,
): mixed {
```

**Remove unused import**: Line 11 - `use Mcp\Server\ClientGateway;`

### 4. Update DrupalResourceTemplateProvider (src/Capability/Provider/DrupalResourceTemplateProvider.php)

**Line 77-81**: Change method signature from:
```php
public function readResource(
  string $uriTemplate,
  string $uri,
  ?ClientGateway $client,
): mixed {
```
To:
```php
public function readResource(
  string $uriTemplate,
  string $uri,
): mixed {
```

**Remove unused import**: Line 14 - `use Mcp\Server\ClientGateway;`

### 5. Update AuthorizingToolProvider (src/Capability/Provider/AuthorizingToolProvider.php)

**Line 71-75**: Change method signature from:
```php
public function executeTool(
  string $toolName,
  array $arguments,
  ?ClientGateway $client,
): CallToolResult|Content|iterable {
```
To:
```php
public function executeTool(
  string $toolName,
  array $arguments,
): CallToolResult|Content|iterable {
```

**Line 80**: Update internal call from:
```php
return $this->innerProvider->executeTool($toolName, $arguments, $client);
```
To:
```php
return $this->innerProvider->executeTool($toolName, $arguments);
```

**Line 106**: Update internal call from:
```php
return $this->innerProvider->executeTool($toolName, $arguments, $client);
```
To:
```php
return $this->innerProvider->executeTool($toolName, $arguments);
```

**Remove unused import**: Line 17 - `use Mcp\Server\ClientGateway;`

### 6. Verification

Run PHPStan to verify all errors are resolved:
```bash
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/src/ --memory-limit=1G
```

Run tests to ensure no regressions:
```bash
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/
```

</details>
