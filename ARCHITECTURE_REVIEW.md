# Architecture Review: Potential Simplifications

**Review Date:** 2025-11-13
**Reviewer:** Claude Code
**Purpose:** Identify gold plating, unnecessary features, and premature optimizations

## Executive Summary

The MCP Server module is **reasonably architected** with justified complexity stemming from protocol translation requirements, OAuth integration, and Drupal's entity system patterns. The codebase demonstrates good practices: proper dependency injection, standard Drupal patterns, minimal custom abstractions, and strong test coverage (91% ratio).

**Overall Assessment:** Not over-engineered. Most complexity is justified.

**Findings:** 5 potential simplifications identified (2 high priority, 3 low priority)

---

## Findings

### 1. Authentication "Optional" Mode ⚠️ HIGH PRIORITY

**Category:** Gold Plating
**Location:** `src/McpBridgeService.php:254-265`, `config/schema/mcp_server.schema.yml:50`

**Issue:**
The authentication system supports three modes: `required`, `optional`, and `disabled`. The "optional" mode adds branching complexity without clear use case:

```php
// Handle optional authentication mode.
if ($authentication_mode === 'optional') {
  // If user is anonymous, execute without scope validation.
  if ($is_anonymous) {
    return $this->executeToolById($tool_config->getToolId(), $parameters);
  }

  // For authenticated users, validate scopes (logs warning on failure).
  $this->validateToolScopes($tool_config, $mcpName, FALSE);

  return $this->executeToolById($tool_config->getToolId(), $parameters);
}
```

**What "Optional" Does:**
- Anonymous users: Execute without any checks
- Authenticated users with insufficient scopes: **Log warning but execute anyway**

**Why This is Gold Plating:**
- The "log warning but proceed" behavior suggests uncertainty about requirements
- If scopes don't matter enough to block execution, why validate them?
- If scopes matter, why allow execution without them?
- This creates a false sense of security in logs

**Impact:**
- Adds 11 lines of branching logic
- Increases cognitive load for understanding authentication flow
- Potentially misleading security posture

**Recommendation:**
Remove "optional" mode. Use `required` (enforce) or `disabled` (don't check).

**Breaking Change:** Yes - configurations using "optional" would need migration

---

### 2. Unused Configuration Schema ⚠️ HIGH PRIORITY

**Category:** Incomplete Implementation
**Location:** `config/schema/mcp_server.schema.yml:1-20`, `src/McpServerFactory.php:49-50`

**Issue:**
Configuration schema defines settings that are hardcoded instead of read from config:

**Schema Definition:**
```yaml
# config/schema/mcp_server.schema.yml
mcp_server.settings:
  type: config_object
  label: 'MCP Server settings'
  mapping:
    server_name:
      type: string
      label: 'Server name'
    server_version:
      type: string
      label: 'Server version'
    pagination_limit:
      type: integer
      label: 'Pagination limit'
    session_ttl:
      type: integer
      label: 'Session TTL'
```

**Actual Implementation:**
```php
// src/McpServerFactory.php:49-50
$builder = Server::builder()
  ->setServerInfo('Drupal MCP Server', '1.0.0')  // Hardcoded!
  ->setPaginationLimit(50)                        // Hardcoded!
```

**Default Configuration:**
```yaml
# config/install/mcp_server.settings.yml
server_name: 'Drupal MCP Server'
server_version: '1.0.0'
pagination_limit: 50
session_ttl: 3600
```

**Why This is Problematic:**
- Configuration exists but is never used
- README.md:278-298 documents configuration that doesn't work
- Users may expect to configure these values
- Schema validation overhead for no benefit
- `session_ttl` is particularly confusing - it's documented but has no code reference

**Impact:**
- Misleading documentation
- Unused config objects in database
- False expectations

**Recommendation:**
**Option A (Preferred):** Implement the configuration properly by injecting config into factory
**Option B:** Remove schema and config file, update README to clarify these are not configurable

**Breaking Change:** No (either makes config work or documents it doesn't)

---

### 3. Scope Discovery Caching

**Category:** Potential Premature Optimization
**Location:** `src/Service/OAuthScopeDiscoveryService.php:56-132`

**Issue:**
Scopes are aggregated from enabled tools, cached permanently, and invalidated on entity changes:

```php
public function getScopesSupported(): array {
  // Check cache first.
  $cache = $this->cacheBackend->get(self::CACHE_ID);
  if ($cache !== FALSE) {
    return $cache->data;
  }

  // ... load configs, aggregate scopes, load scope entities ...

  // Cache the result.
  $this->cacheBackend->set(
    self::CACHE_ID,
    $scope_names,
    Cache::PERMANENT,
    [self::CACHE_TAG]
  );

  return $scope_names;
}
```

**Cache Invalidation:**
- Triggered when any `mcp_tool_config` entity is saved/deleted
- Uses cache tag: `mcp_server:discovery`

**Usage:**
- Called by `ResourceMetadataSubscriber` for `/.well-known/oauth-protected-resource` endpoint
- This is the RFC 9728 OAuth metadata endpoint

**Why This Might Be Premature:**
- Scope aggregation is lightweight (loop through configs, load entities)
- Metadata endpoint typically called infrequently (client discovery phase)
- Cache adds complexity: storage, invalidation, tag management
- No evidence of performance issues without caching

**Counter-Arguments (Why Caching May Be Justified):**
- OAuth metadata endpoint could be called frequently by aggressive clients
- Entity loading can be expensive in large sites
- Drupal's cache system makes this nearly free to implement
- Cache invalidation is already needed for tool discovery

**Impact:**
- ~40 lines of caching logic
- Cache backend dependency
- Cache tag management

**Recommendation:**
**Low Priority:** Monitor usage patterns. If `/.well-known/oauth-protected-resource` is rarely called, consider removing cache. Otherwise, retain as defensive optimization.

**Breaking Change:** No (internal implementation detail)

---

### 4. Error Marker String Detection

**Category:** Workaround for External Library Limitation
**Location:** `src/Controller/McpServerController.php:82-139`

**Issue:**
The controller inspects JSON-RPC response bodies for special error markers:

```php
// Check for authentication error marker.
if (str_contains($error_message, '[AUTH_REQUIRED]')) {
  // Convert to HTTP 401
}

// Check for insufficient scope error marker.
if (str_contains($error_message, '[INSUFFICIENT_SCOPE]')) {
  // Convert to HTTP 403
}
```

**Why This Pattern Exists:**
The MCP SDK catches exceptions from tool handlers and wraps them as JSON-RPC INTERNAL_ERROR (-32603). Custom exceptions (`AuthenticationRequiredException`, `InsufficientScopeException`) get buried inside error messages.

**Why This is a Code Smell:**
- String parsing of JSON-RPC error messages is fragile
- Marker strings like `[AUTH_REQUIRED]` are magic constants
- Tightly couples exception messages to controller logic
- Easy to break if exception messages change

**Counter-Arguments:**
- This is the **only practical solution** given SDK limitations
- Markers are clearly documented in exception classes
- Alternative would require forking/modifying the MCP SDK
- The controller already has try-catch for direct exception handling (lines 143-199)

**Impact:**
- ~50 lines of error detection logic
- String matching fragility
- But: necessary workaround for SDK architecture

**Recommendation:**
**Low Priority:** Document this as a known limitation. Consider contributing exception propagation improvements to the MCP SDK upstream. Retain current implementation as pragmatic solution.

**Breaking Change:** No

---

### 5. McpBridgeService Complexity

**Category:** Potential SRP Violation
**Location:** `src/McpBridgeService.php` (461 lines)

**Issue:**
`McpBridgeService` handles multiple concerns:

1. **Tool Discovery** (lines 60-121): `getEnabledTools()`
2. **Tool Loading** (lines 133-202): `getMcpTool()`
3. **Tool Execution** (lines 222-269): `executeMcpTool()`
4. **Authentication** (lines 233-252): Authentication mode logic
5. **Authorization** (lines 407-458): `validateToolScopes()`
6. **Utility Methods** (lines 280-387): Config loading, Tool API delegation, lookups

**Dependencies:** 5 injected services
- ToolApiDiscovery
- EntityTypeManagerInterface
- LoggerChannelInterface
- OAuthScopeValidator
- AccountProxyInterface

**Why This Could Be Over-Engineered:**
- Single class doing discovery, security, and execution
- 461 lines is large for a service class
- Multiple responsibilities per Single Responsibility Principle

**Counter-Arguments (Why Current Design May Be Justified):**
- These concerns are **highly cohesive** - they all relate to "bridging Tool API with MCP"
- Splitting would create circular dependencies or need for an orchestrator
- Current design has clear, well-documented public API (8 methods)
- Breaking this apart could create more complexity through indirection

**Potential Split:**
- `McpToolRegistry`: Discovery and loading (getEnabledTools, getMcpTool, etc.)
- `McpToolAuthorizer`: Authentication and authorization (validateToolScopes, scope checking)
- `McpToolExecutor`: Execution orchestration (executeMcpTool)

**Impact of Split:**
- +3 service classes
- +2 service dependencies (executor depends on registry + authorizer)
- More indirection for clients
- Potentially clearer separation of concerns

**Recommendation:**
**Low Priority:** Current design is acceptable. Only split if:
1. You need to swap authorization implementations
2. Tool discovery becomes significantly more complex
3. The class grows beyond 600-700 lines

**Breaking Change:** No (internal refactoring)

---

## Non-Issues: Complexity That is Justified

### PSR-7 Bridge Conversions

**Location:** Multiple (Controller, OAuthScopeValidator)

**Pattern:**
```php
// HttpFoundation → PSR-7 → PSR-7 → HttpFoundation
$psr7_request = $this->httpMessageFactory->createRequest($request);
$resource_server = $this->resourceServerFactory->get();
$output_psr7_request = $resource_server->validateAuthenticatedRequest($psr7_request);
$auth_request = $this->httpFoundationFactory->createRequest($output_psr7_request);
```

**Why This Looks Like Over-Engineering:**
- Multiple conversions in a single request cycle
- Bridge services needed (2 injected dependencies)

**Why This Is Actually Justified:**
- MCP SDK requires PSR-7 (not Drupal's HttpFoundation)
- Simple OAuth library requires PSR-7 (not Drupal's HttpFoundation)
- Drupal core uses HttpFoundation everywhere
- **No alternative** without reimplementing both libraries

**Verdict:** **Not over-engineered** - required by architectural constraints

---

### Configuration Entity System

**Location:** `src/Entity/McpToolConfig.php` (273 lines)

**Why It's Complex:**
- 15 public methods for field access
- Cache invalidation triggers
- Entity form with autocomplete
- List builder for admin UI

**Why This Is Justified:**
- Using Drupal's standard config entity pattern
- **Not over-engineered** - this is how Drupal config entities work
- Alternative (custom storage) would be genuinely over-engineered

**Verdict:** **Appropriate complexity** for Drupal

---

### Schema Conversion Logic

**Location:** `src/ToolApiDiscovery.php` (363 lines)

**Why It's Complex:**
- Converts 10+ Drupal typed data types to JSON Schema
- Handles constraints (length, range, pattern, enum)
- Complex mapping logic

**Why This Is Justified:**
- Protocol translation is inherently complex
- Tool API uses Drupal's type system
- MCP uses JSON Schema
- **Cannot be simplified** without losing functionality

**Verdict:** **Essential complexity**

---

## Metrics Summary

| Metric | Value | Assessment |
|--------|-------|------------|
| Production LOC | 1,724 | Reasonable |
| Test LOC | 1,574 | Excellent |
| Test Ratio | 91% | Very strong |
| Largest Class | 461 LOC (McpBridgeService) | Acceptable |
| Services | 12 | Appropriate |
| Custom Exceptions | 2 | Appropriate |
| Plugin Systems | 0 (uses Tool API) | Good |
| Factory Interfaces | 0 | Good (no premature abstraction) |
| Abstraction Layers | Minimal | Good |

---

## Recommendations Priority

### High Priority
1. **Remove "optional" authentication mode** - Gold plating with unclear use case
2. **Implement or remove configuration schema** - Currently misleading

### Low Priority
3. **Document scope caching rationale** - Monitor and potentially simplify
4. **Document error marker detection** - Known limitation, consider upstream fix
5. **Consider splitting McpBridgeService** - Only if it grows significantly

### Non-Actions
- PSR-7 bridges: Keep (required by libraries)
- Config entity complexity: Keep (standard Drupal pattern)
- Schema conversion: Keep (essential complexity)

---

## Conclusion

The MCP Server module demonstrates **solid architectural decisions** with minimal over-engineering. The two high-priority findings are relatively minor:
1. One questionable authentication mode
2. Unused configuration schema

The codebase avoids common over-engineering pitfalls:
- ❌ No unnecessary factory interfaces
- ❌ No abstract factory patterns
- ❌ No strategy pattern without need
- ❌ No custom plugin system when Tool API suffices
- ❌ No repository pattern on entities
- ❌ No DTO/mapper layers
- ✅ Uses Drupal's standard patterns
- ✅ Minimal custom abstractions
- ✅ Strong test coverage
- ✅ Clear service boundaries

**Total Production Code:** 1,724 lines to bridge three systems (Drupal Tool API ↔ MCP Protocol ↔ OAuth 2.0) and implement two RFCs is **reasonable and justified**.
