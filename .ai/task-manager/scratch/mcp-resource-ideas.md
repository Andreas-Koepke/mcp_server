# MCP Resource Ideas for Drupal

> **TL;DR**: This document identifies **100+ MCP Resource candidates** for Drupal sites, organized into 5 categories: Core Content Entities, Configuration Entities, Contrib Module Resources, Site Architecture, and Advanced Resources. **CRITICAL**: Includes comprehensive security framework with 5 security classification levels (PUBLIC, RESTRICTED, PRIVILEGED, SENSITIVE, DANGEROUS), detailed threat analysis, and mandatory implementation requirements to prevent information disclosure and PII leakage. Implementation is recommended in 4 phases, with security as the primary consideration.

## Executive Summary

This document outlines comprehensive candidates for MCP (Model Context Protocol) Resources in Drupal sites. MCP Resources provide a standardized way for AI assistants to discover and access contextual data about a Drupal site, enabling better understanding of site architecture, content structure, and configuration.

**Security is paramount**: This document provides a complete security framework to prevent information disclosure, PII leakage, and other vulnerabilities that could arise from exposing site data via MCP.

Based on the MCP specification and analysis of Drupal's ecosystem, this document categorizes potential resources into:
- **Drupal Core Entities** (content and configuration)
- **Contributed Module Entities** (popular modules like Webform, Search API, Paragraphs)
- **Site Architecture Resources** (metadata, schemas, routing)
- **Dynamic Template Resources** (parameterized access patterns)
- **Security Classifications** (5 levels from PUBLIC to DANGEROUS)

### Quick Stats

- **100+ Resource Types** identified across all categories
- **5 Security Classification Levels** (PUBLIC, RESTRICTED, PRIVILEGED, SENSITIVE, DANGEROUS)
- **5 Major Security Threats** analyzed with mitigation strategies
- **4 Implementation Phases** from foundation to specialized tools, security-vetted
- **8 Core Content Entities** (Nodes, Users, Taxonomy, Media, etc.)
- **8 Configuration Entity Types** (Content Types, Views, Fields, etc.)
- **7 Contrib Modules** covered (Webform, Search API, Paragraphs, etc.)
- **8 Advanced Resource Ideas** (Relationship graphs, audits, workflows, etc.)
- **Comprehensive Security Matrix** classifying every resource by risk level

---

## Table of Contents

1. [Understanding MCP Resources](#understanding-mcp-resources)
   - What are MCP Resources?
   - Resource vs Resource Template
   - URI Schemes
   - Resource Metadata

2. [Security & Permissions Framework](#security--permissions-framework)
   - 2.1 [Security Risk Overview](#21-security-risk-overview)
   - 2.2 [Security Classification Levels](#22-security-classification-levels)
   - 2.3 [Common Security Threats](#23-common-security-threats)
   - 2.4 [Resource Security Matrix](#24-resource-security-matrix)
   - 2.5 [Implementation Security Requirements](#25-implementation-security-requirements)
   - 2.6 [Data Filtering Guidelines](#26-data-filtering-guidelines)
   - 2.7 [Audit and Logging Requirements](#27-audit-and-logging-requirements)

3. [Drupal Core Content Entities](#1-drupal-core-content-entities)
   - 1.1 [Nodes (Content)](#11-nodes-content)
   - 1.2 [Users](#12-users)
   - 1.3 [Taxonomy Terms](#13-taxonomy-terms)
   - 1.4 [Media Entities](#14-media-entities)
   - 1.5 [Comments](#15-comments)
   - 1.6 [Files](#16-files)
   - 1.7 [Menu Links](#17-menu-links)
   - 1.8 [Blocks](#18-blocks)

3. [Drupal Core Configuration Entities](#2-drupal-core-configuration-entities)
   - 2.1 [Content Types (Node Types)](#21-content-types-node-types)
   - 2.2 [Vocabularies](#22-vocabularies)
   - 2.3 [View Modes & Form Modes](#23-view-modes--form-modes)
   - 2.4 [Views](#24-views)
   - 2.5 [Image Styles](#25-image-styles)
   - 2.6 [Text Formats & Filters](#26-text-formats--filters)
   - 2.7 [Roles & Permissions](#27-roles--permissions)
   - 2.8 [Field Storage & Instance Configuration](#28-field-storage--instance-configuration)

4. [Contributed Module Resources](#3-contributed-module-resources)
   - 3.1 [Webform Module](#31-webform-module)
   - 3.2 [Search API Module](#32-search-api-module)
   - 3.3 [Paragraphs Module](#33-paragraphs-module)
   - 3.4 [Layout Builder](#34-layout-builder)
   - 3.5 [Field Group Module](#35-field-group-module)
   - 3.6 [Pathauto Module](#36-pathauto-module)
   - 3.7 [Metatag Module](#37-metatag-module)

5. [Site Architecture & Metadata Resources](#4-site-architecture--metadata-resources)
   - 4.1 [Module List](#41-module-list)
   - 4.2 [Theme Information](#42-theme-information)
   - 4.3 [Route Definitions](#43-route-definitions)
   - 4.4 [Entity Type Definitions](#44-entity-type-definitions)
   - 4.5 [Database Schema](#45-database-schema)
   - 4.6 [Site Configuration](#46-site-configuration)
   - 4.7 [Configuration Export](#47-configuration-export)

6. [Advanced & Creative Resources](#5-advanced--creative-resources)
   - 5.1 [Content Relationships](#51-content-relationships)
   - 5.2 [Field Usage Statistics](#52-field-usage-statistics)
   - 5.3 [Content Audit](#53-content-audit)
   - 5.4 [Permission Matrix](#54-permission-matrix)
   - 5.5 [Change Log / Revisions](#55-change-log--revisions)
   - 5.6 [Workflow States](#56-workflow-states)
   - 5.7 [Cache Tags & Contexts](#57-cache-tags--contexts)
   - 5.8 [API Documentation](#58-api-documentation)

7. [Implementation Considerations](#6-implementation-considerations)
   - 6.1 [URI Scheme Design](#61-uri-scheme-design)
   - 6.2 [Performance Considerations](#62-performance-considerations)
   - 6.3 [Security & Access Control](#63-security--access-control)
   - 6.4 [Resource Metadata](#64-resource-metadata)
   - 6.5 [MIME Types](#65-mime-types)
   - 6.6 [Change Notifications](#66-change-notifications)
   - 6.7 [Content Serialization](#67-content-serialization)

8. [Prioritization Recommendations](#7-prioritization-recommendations)
   - [Phase 1: Foundation (Must-Have)](#phase-1-foundation-must-have)
   - [Phase 2: Popular Modules (High Value)](#phase-2-popular-modules-high-value)
   - [Phase 3: Advanced Features (Nice-to-Have)](#phase-3-advanced-features-nice-to-have)
   - [Phase 4: Developer Tools (Specialized)](#phase-4-developer-tools-specialized)

9. [Resource Template Patterns](#8-resource-template-patterns)
   - Common Patterns
   - Auto-completion Support

10. [Success Metrics](#9-success-metrics)
    - How to Measure Value
    - Example Use Cases

11. [Conclusion](#10-conclusion)
    - Key Recommendations
    - Next Steps

---

## Understanding MCP Resources

### What are MCP Resources?

From the [MCP specification](https://modelcontextprotocol.io/specification/2025-06-18/server/resources):

> MCP Resources provide a standardized way for servers to expose resources to clients. These include files, database schemas, and application-specific information, each identified by a unique URI.

### Resource vs Resource Template

- **Resources**: Concrete, discoverable items (e.g., `drupal://node/123`, `drupal://vocabulary/tags`)
- **Resource Templates**: URI templates with parameters (e.g., `drupal://node/{nid}`, `drupal://view/{view_id}/{display_id}`)

### URI Schemes

Standard schemes include `file://`, `https://`, `git://`, and custom schemes like `drupal://`, `config://`, `entity://`.

### Resource Metadata

Resources support annotations for better client handling:
- **audience**: Target `user` and/or `assistant`
- **priority**: 0.0–1.0 importance scale (helps clients prioritize context)
- **lastModified**: ISO 8601 timestamp

---

## Security & Permissions Framework

### 2.1 Security Risk Overview

Exposing Drupal site data through MCP Resources creates significant security considerations. This section analyzes potential information disclosure risks and provides a framework for secure implementation.

**Critical Security Principle**: Default to restrictive access. Every resource must be evaluated for security implications before implementation.

**Primary Security Concerns**:

1. **Information Disclosure**: Revealing site architecture, business logic, or internal structure that aids attackers
2. **PII Leakage**: Exposing personally identifiable information without proper authorization
3. **Enumeration Attacks**: Allowing attackers to list users, content, or system components
4. **Version Disclosure**: Revealing software versions that expose known vulnerabilities
5. **Permission Escalation**: Showing capabilities or content beyond user's access level
6. **Business Logic Exposure**: Revealing proprietary workflows, algorithms, or processes

### 2.2 Security Classification Levels

All resources must be classified into one of these security levels:

#### PUBLIC (Green)
**Definition**: Safe to expose to any authenticated user with basic site access

**Characteristics**:
- Contains only public, published information
- No PII or sensitive data
- Structure/schema information that doesn't aid attacks
- Already visible through standard Drupal UI

**Examples**:
- Published node content (respecting entity access)
- Public taxonomy terms
- Content type definitions (schema only, not config details)
- Published menu structures

**Default Permissions**: `access content` or equivalent basic permission

---

#### RESTRICTED (Yellow)
**Definition**: Requires specific Drupal permissions matching the resource type

**Characteristics**:
- Sensitive operational data
- Unpublished or draft content
- Configuration that reveals site behavior
- Aggregated statistics without PII

**Examples**:
- Unpublished nodes (requires appropriate view permission)
- View configurations (requires view administration permission)
- Webform structure without submissions (requires webform view permission)
- Media library items (requires media access permission)

**Default Permissions**: Resource-specific permissions (e.g., `view any unpublished content`, `administer views`)

---

#### PRIVILEGED (Orange)
**Definition**: Administrator or role-specific access only

**Characteristics**:
- System configuration and architecture
- User account information
- Permission and role definitions
- Module and theme information

**Examples**:
- User account details (requires `administer users` or `access user profiles`)
- Role and permission configurations (requires `administer permissions`)
- Module list with versions (requires `administer modules`)
- Route definitions (requires `administer site configuration`)

**Default Permissions**: `administer [resource_type]` or `access administration pages`

---

#### SENSITIVE (Red)
**Definition**: Highly restricted, must implement additional data filtering beyond permissions

**Characteristics**:
- Contains PII that must be filtered per-field
- User-submitted data from forms
- Email addresses and contact information
- Revision history with author details

**Examples**:
- User entities (must filter email, login times, IP addresses)
- Webform submissions (must filter based on submission-level permissions)
- Comment author details (must respect comment access + user privacy)
- Revision logs (must filter author information)

**Default Permissions**: Specific permission + additional field-level filtering

**Required Filters**:
- Strip email addresses unless user has `view user email addresses` permission
- Remove IP addresses and session data
- Filter fields marked as private or sensitive
- Respect field-level access control modules (if installed)

---

#### DANGEROUS (Black)
**Definition**: Should NOT be exposed as automatic resources due to high security risk

**Characteristics**:
- Reveals attack surface or vulnerabilities
- Contains credentials or secrets
- Exposes database structure
- Shows internal system details useful for exploitation

**Examples**:
- Database schema with table/column details
- Full configuration export (may contain secrets)
- Password hashes or encryption keys
- API credentials or OAuth tokens
- Detailed error logs with stack traces
- File system paths and directory structures

**Recommendation**: Do NOT implement these resources, or require explicit opt-in with security warnings

---

### 2.3 Common Security Threats

#### Threat: Enumeration Attacks

**Description**: Attackers iterate through resource IDs to discover content, users, or system components

**Affected Resources**:
- `drupal://user/list` - Lists all user accounts
- `drupal://user/{uid}` - Enumerate users by incrementing UID
- `drupal://node/{nid}` - Discover unpublished content by ID
- `drupal://file/list` - Find uploaded files

**Mitigation**:
- Require `access user profiles` for user lists
- Apply entity access checks on every item in lists
- Paginate results and rate-limit requests
- Filter unpublished/private content unless user has permission
- Consider UUIDs instead of sequential IDs for sensitive resources

---

#### Threat: Version Disclosure

**Description**: Revealing module/theme versions exposes known CVEs and vulnerabilities

**Affected Resources**:
- `drupal://system/module/list` - Shows module versions
- `drupal://system/theme/list` - Shows theme versions
- `config://export/full` - Contains version information

**Mitigation**:
- Require `administer modules` permission for version information
- Strip version numbers for non-admin users
- Document that exposing versions aids attackers
- Consider opt-in flag for including versions

---

#### Threat: PII Leakage

**Description**: Exposing user email, names, addresses, or other personal data without authorization

**Affected Resources**:
- `drupal://user/*` - User accounts with email/profile data
- `drupal://webform/*/submissions` - Form submissions with user input
- `drupal://comment/*` - Comments with author info
- Node author fields, revision authors

**Mitigation**:
- Create whitelist of safe user fields (uid, username only)
- Require specific permission for email access (e.g., `view user email addresses`)
- Filter PII from webform submissions (implement field-level access)
- Respect GDPR/privacy settings if privacy module installed
- Never expose: passwords (even hashed), security questions, session tokens

---

#### Threat: Business Logic Disclosure

**Description**: Revealing proprietary workflows, algorithms, or business processes

**Affected Resources**:
- `config://view/*` - Custom business logic in views
- `drupal://workflow/*` - Content approval workflows
- `drupal://webform/*/handlers` - Email recipients, integrations
- `drupal://rules/*` (if Rules module) - Business automation

**Mitigation**:
- Require admin permissions for configuration resources
- Consider sanitizing handler configurations (hide email addresses, API endpoints)
- Document that business logic may contain proprietary information
- Allow site builders to mark resources as excluded from MCP

---

#### Threat: Configuration Disclosure

**Description**: Exposing site configuration that aids social engineering or technical attacks

**Affected Resources**:
- `config://system.site` - Site email, potentially admin email
- `config://system.performance` - Reveals caching strategy
- `drupal://search_api/server/*` - Solr/Elasticsearch connection details
- SMTP or email gateway configurations

**Mitigation**:
- Require `administer site configuration` permission
- Strip sensitive keys: passwords, API keys, private tokens
- Redact connection strings and hostnames
- Never expose: SMTP credentials, API secrets, encryption keys

---

### 2.4 Resource Security Matrix

This table classifies all proposed resources by security level and required permissions.

| Resource | Security Level | Minimum Permission | Additional Filtering Required | Notes |
|----------|---------------|-------------------|------------------------------|-------|
| **Content Entities** |
| `drupal://node/{nid}` (published) | PUBLIC | `access content` | Respect entity access | Safe for published content only |
| `drupal://node/unpublished` | RESTRICTED | `view any unpublished content` | Entity access per item | Must check per-node permissions |
| `drupal://node/{nid}/revisions` | RESTRICTED | `view all revisions` | Filter author details | Consider SENSITIVE if author info included |
| `drupal://user/list` | PRIVILEGED | `administer users` OR `access user profiles` | Yes - filter email/PII | Must implement field filtering |
| `drupal://user/{uid}` | SENSITIVE | `access user profiles` | Yes - extensive field filtering | Whitelist: uid, name only by default |
| `drupal://user/current` | RESTRICTED | Authenticated user | Yes - filter sensitive fields | Only expose current user's own data |
| `drupal://taxonomy/term/*` | PUBLIC | `access content` | Respect term access | Generally safe, check field access |
| `drupal://media/*` | RESTRICTED | `view media` | Respect file access | Check file access permissions |
| `drupal://comment/*` | RESTRICTED | `access comments` | Filter author PII | Must filter author emails |
| `drupal://file/*` | PRIVILEGED | `access private files` OR admin | Check file access handlers | Private files need strict control |
| `drupal://menu/*` | PUBLIC | `access content` | None | Generally safe, public navigation |
| `drupal://block/*` | RESTRICTED | `administer blocks` | Strip visibility conditions | Conditions may reveal user data |
| **Configuration Entities** |
| `config://node_type/*` | PUBLIC | `access content` | None | Schema is generally safe to expose |
| `config://vocabulary/*` | PUBLIC | `access content` | None | Safe metadata |
| `config://view_mode/*` | RESTRICTED | `administer display modes` | None | Low risk but restrict to admins |
| `config://view/*` | PRIVILEGED | `administer views` | None | Business logic - admin only |
| `config://image_style/*` | RESTRICTED | `administer image styles` | None | Low risk |
| `config://text_format/*` | RESTRICTED | `administer filters` | None | Security implications for filters |
| `config://role/*` | PRIVILEGED | `administer permissions` | None | Critical access control info |
| `config://field/*` | PUBLIC | `access content` | None | Field schema generally safe |
| **Contrib Modules** |
| `drupal://webform/list` | RESTRICTED | `access any webform` | None | Form structure only |
| `drupal://webform/*/submissions` | SENSITIVE | Webform access rules | Yes - critical PII filtering | Highest risk resource |
| `drupal://webform/*/submission/{sid}` | SENSITIVE | Submission access + ownership | Yes - field-level access | Check per-submission permissions |
| `drupal://search_api/server/*` | PRIVILEGED | `administer search_api` | Strip connection credentials | Contains server credentials |
| `drupal://search_api/index/*` | RESTRICTED | `administer search_api` | None | Configuration details |
| `drupal://paragraphs/*` | RESTRICTED | Parent entity access | Inherit from parent | Check parent node access |
| `drupal://layout/*` | RESTRICTED | `configure any layout` | None | Configuration details |
| **Site Architecture** |
| `drupal://system/module/list` | PRIVILEGED | `administer modules` | Strip versions for non-admins | Version disclosure risk |
| `drupal://system/theme/*` | PRIVILEGED | `administer themes` | Strip versions | Version disclosure risk |
| `drupal://routing/*` | PRIVILEGED | `administer site configuration` | None | Reveals site structure |
| `drupal://entity_type/*` | RESTRICTED | `administer content types` | None | Architectural information |
| `drupal://database/schema` | DANGEROUS | DO NOT IMPLEMENT | N/A | Critical security risk |
| `config://system.site` | PRIVILEGED | `administer site configuration` | Strip admin email if sensitive | May contain admin contact |
| `config://export/full` | DANGEROUS | DO NOT AUTO-EXPOSE | Strip all secrets | May contain credentials |
| **Advanced Resources** |
| `drupal://graph/*` | RESTRICTED | Entity access per node | Check all referenced entities | Aggregates access from multiple entities |
| `drupal://field/usage/*` | RESTRICTED | `administer content types` | None | Metadata only |
| `drupal://audit/*` | RESTRICTED | `administer content` | None | Audit results may be privileged |
| `drupal://permission/matrix` | PRIVILEGED | `administer permissions` | None | Security-sensitive information |
| `drupal://revision/*` | RESTRICTED | `view all revisions` | Filter author details | Consider author PII |
| `drupal://workflow/*` | RESTRICTED | Workflow access permissions | None | Business logic |
| `drupal://cache/*` | PRIVILEGED | `administer site configuration` | None | Technical information |
| `drupal://api/*` | PRIVILEGED | `administer site configuration` | None | Internal architecture |

---

### 2.5 Implementation Security Requirements

All MCP Resource implementations MUST follow these security requirements:

#### 1. Permission Checks (MANDATORY)

Every resource access must:

```php
// Check user has permission for this resource type
if (!$this->currentUser->hasPermission('required permission')) {
  throw new AccessDeniedHttpException('Insufficient permissions');
}

// For entity resources, ALWAYS check entity access
$entity = $this->entityTypeManager->getStorage($entity_type)->load($id);
if (!$entity || !$entity->access('view')) {
  throw new AccessDeniedHttpException('Access denied to entity');
}
```

#### 2. Data Filtering (REQUIRED for SENSITIVE/PRIVILEGED)

Implement whitelist-based field filtering:

```php
// WRONG: Return all fields
return $entity->toArray();

// CORRECT: Whitelist safe fields
$safe_fields = ['id', 'title', 'created', 'status'];
$data = [];
foreach ($safe_fields as $field_name) {
  if ($entity->hasField($field_name)) {
    $data[$field_name] = $entity->get($field_name)->getValue();
  }
}

// For privileged users, add additional fields
if ($this->currentUser->hasPermission('view user email')) {
  $data['mail'] = $entity->get('mail')->value;
}
```

#### 3. Rate Limiting (REQUIRED for lists)

Implement rate limiting to prevent enumeration:

```php
// Limit list endpoints
$this->rateLimiter->checkRateLimit(
  $this->currentUser->id(),
  'mcp_resource_list',
  100, // Max 100 requests
  3600 // Per hour
);
```

#### 4. Pagination (MANDATORY for lists)

All list resources must paginate:

```php
// NEVER return unlimited results
$query = $storage->getQuery()
  ->accessCheck(TRUE) // CRITICAL: Always enable access checking
  ->range($offset, min($limit, 100)) // Cap at 100 items
  ->execute();
```

#### 5. Audit Logging (REQUIRED for SENSITIVE/DANGEROUS)

Log access to sensitive resources:

```php
$this->logger->notice('MCP Resource access: @resource by @user', [
  '@resource' => $resource_uri,
  '@user' => $this->currentUser->getAccountName(),
  'ip' => $request->getClientIp(),
]);
```

#### 6. Configuration Sanitization

Strip secrets from configuration exports:

```php
$sensitive_keys = ['password', 'api_key', 'secret', 'token', 'private_key'];
foreach ($config as $key => $value) {
  if (preg_match('/(' . implode('|', $sensitive_keys) . ')/i', $key)) {
    $config[$key] = '[REDACTED]';
  }
}
```

---

### 2.6 Data Filtering Guidelines

#### User Entity Filtering

**Always Safe** (PUBLIC with `access content`):
- User ID (uid)
- Username (name) - if public usernames enabled
- Account created timestamp (if anonymized)

**Conditionally Safe** (RESTRICTED with specific permissions):
- Display name (requires `access user profiles`)
- User picture (requires `access user profiles`)
- Roles (requires `view user roles` or admin)
- Last access time (requires `administer users`)

**Never Expose** (DANGEROUS):
- Email address (requires `view user email addresses` - create custom permission)
- Password hash
- Session tokens
- Login IP addresses
- Security question/answer
- Password reset tokens
- Two-factor authentication secrets

#### Webform Submission Filtering

**Critical**: Webform submissions are highest-risk resources

**Requirements**:
1. Check webform-level access (can user view submissions?)
2. Check submission-level access (ownership, access rules)
3. Check field-level access (sensitive fields flagged in webform config)
4. Apply conditional field access (based on roles/state)

**Filter Examples**:
```php
// Check webform access
if (!$webform->access('submission_view_any')) {
  return AccessResult::forbidden();
}

// Check submission ownership or permission
if ($submission->getOwnerId() != $this->currentUser->id() &&
    !$this->currentUser->hasPermission('view any webform submission')) {
  return AccessResult::forbidden();
}

// Filter sensitive fields
foreach ($submission->getData() as $field_name => $value) {
  $element = $webform->getElement($field_name);
  if (!empty($element['#access_view_roles'])) {
    // Check role-based field access
    $allowed_roles = $element['#access_view_roles'];
    if (!array_intersect($allowed_roles, $this->currentUser->getRoles())) {
      unset($data[$field_name]); // Remove field from output
    }
  }
}
```

#### Configuration Filtering

**Sensitive Configuration Keys** (must redact):
- `*password*`
- `*api_key*`
- `*secret*`
- `*token*`
- `*private_key*`
- `*credential*`
- Connection strings with embedded passwords
- SMTP authentication details
- OAuth client secrets

**Safe Configuration** (generally okay to expose to admins):
- Entity type definitions
- Field schema definitions
- View display modes
- Public API endpoints
- Site name, slogan, frontend URLs

---

### 2.7 Audit and Logging Requirements

#### What to Log

**MANDATORY Logging** (SENSITIVE/DANGEROUS resources):
- User ID accessing resource
- Resource URI requested
- Timestamp
- IP address
- User agent
- Success/failure result

**OPTIONAL Logging** (RESTRICTED/PRIVILEGED):
- Resource type accessed
- Number of items returned
- Query parameters used

#### Log Example

```php
use Drupal\Core\Logger\LoggerChannelInterface;

$this->logger->info('MCP Resource accessed', [
  'resource_uri' => $uri,
  'user_id' => $this->currentUser->id(),
  'user_name' => $this->currentUser->getAccountName(),
  'ip_address' => $request->getClientIp(),
  'user_agent' => $request->headers->get('User-Agent'),
  'result_count' => count($results),
  'security_level' => 'SENSITIVE',
]);
```

#### Security Monitoring

Implement alerts for:
- Rapid successive requests (potential enumeration)
- Access to DANGEROUS resources
- Failed permission checks
- Large bulk exports
- Access from unusual IP addresses

---

## 1. Drupal Core Content Entities

These are the fundamental content entities in Drupal core.

### 1.1 Nodes (Content)

**Purpose**: Primary content items - articles, pages, custom content types

**Resource Examples**:
- `drupal://node/list` - List all nodes with pagination
- `drupal://node/{nid}` - Template for accessing specific node
- `drupal://node/{nid}/revisions` - Node revision history
- `drupal://node/type/{type}` - All nodes of a specific content type
- `drupal://node/published` - All published nodes
- `drupal://node/unpublished` - Unpublished nodes

**Content Format**: JSON with node data including:
- Title, body, fields
- Author, created/updated timestamps
- Publication status
- Content type
- Field values with proper type casting
- URL aliases

**Priority**: **High** (0.9) - Core content is essential context
**Audience**: Both `user` and `assistant`

### 1.2 Users

**Purpose**: User accounts, roles, permissions

**Resource Examples**:
- `drupal://user/list` - List all users
- `drupal://user/{uid}` - Specific user profile
- `drupal://user/role/{role_id}` - Users by role
- `drupal://user/current` - Current authenticated user

**Content Format**: JSON with user data:
- Username, email (filtered by permissions)
- Roles and permissions
- User fields
- Account status
- Last login

**Priority**: **Medium** (0.6)
**Audience**: `assistant` (sensitive data requires access controls)
**Security Note**: Must respect privacy - filter email/PII based on permissions

### 1.3 Taxonomy Terms

**Purpose**: Categorization and tagging system

**Resource Examples**:
- `drupal://taxonomy/vocabulary/list` - All vocabularies
- `drupal://taxonomy/vocabulary/{vocab_id}` - Specific vocabulary structure
- `drupal://taxonomy/term/{tid}` - Specific term
- `drupal://taxonomy/term/tree/{vocab_id}` - Hierarchical term tree
- `drupal://taxonomy/vocabulary/{vocab_id}/terms` - All terms in vocabulary

**Content Format**: JSON with:
- Term name, description
- Parent/child relationships (hierarchy)
- Weight (ordering)
- Field values
- Usage count (how many nodes use this term)

**Priority**: **High** (0.8) - Critical for understanding content organization
**Audience**: Both `user` and `assistant`

### 1.4 Media Entities

**Purpose**: Managed media assets - images, documents, videos, audio

**Resource Examples**:
- `drupal://media/list` - All media entities
- `drupal://media/{mid}` - Specific media entity
- `drupal://media/type/{media_type}` - Media by type (image, document, video, etc.)
- `drupal://media/{mid}/file` - Actual file resource
- `drupal://media/unused` - Unused media entities

**Content Format**: JSON with:
- Media name, type
- Source field (file reference, remote URL)
- MIME type
- File size
- Thumbnail URL
- Usage tracking (where media is referenced)

**Priority**: **Medium** (0.7)
**Audience**: Both `user` and `assistant`

### 1.5 Comments

**Purpose**: User discussions and feedback on content

**Resource Examples**:
- `drupal://comment/{cid}` - Specific comment
- `drupal://comment/node/{nid}` - All comments on a node
- `drupal://comment/type/{comment_type}` - Comments by type
- `drupal://comment/recent` - Recently posted comments

**Content Format**: JSON with:
- Comment subject, body
- Author information
- Thread hierarchy
- Status (published/unpublished)
- Created timestamp

**Priority**: **Low** (0.4)
**Audience**: `assistant`

### 1.6 Files

**Purpose**: Managed files (lower-level than Media)

**Resource Examples**:
- `drupal://file/{fid}` - Specific file metadata
- `drupal://file/list` - All managed files
- `drupal://file/orphaned` - Files not referenced anywhere
- `drupal://file/type/{extension}` - Files by extension (pdf, jpg, etc.)

**Content Format**: JSON with:
- Filename, URI, URL
- MIME type, size
- Owner user
- Usage count
- Created timestamp

**Priority**: **Low** (0.5)
**Audience**: `assistant`

### 1.7 Menu Links

**Purpose**: Site navigation structure

**Resource Examples**:
- `drupal://menu/{menu_id}` - Specific menu tree
- `drupal://menu/list` - All menus
- `drupal://menu/{menu_id}/tree` - Hierarchical menu structure
- `drupal://menu/link/{mlid}` - Specific menu link

**Content Format**: JSON with:
- Menu link title, URL
- Parent/child relationships
- Weight, enabled status
- Route parameters
- Full tree structure

**Priority**: **High** (0.8) - Essential for understanding site structure
**Audience**: Both `user` and `assistant`

### 1.8 Blocks

**Purpose**: Reusable content blocks

**Resource Examples**:
- `drupal://block/list` - All block instances
- `drupal://block/{block_id}` - Specific block configuration
- `drupal://block/region/{theme}/{region}` - Blocks in a theme region
- `drupal://block/custom/list` - Custom content blocks

**Content Format**: JSON with:
- Block label, ID
- Plugin ID and configuration
- Region, theme
- Visibility conditions
- Weight

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

---

## 2. Drupal Core Configuration Entities

Configuration entities define the structure and behavior of a Drupal site.

### 2.1 Content Types (Node Types)

**Purpose**: Define structure for different types of content

**Resource Examples**:
- `config://node_type/list` - All content types
- `config://node_type/{type_id}` - Specific content type with field definitions
- `config://node_type/{type_id}/fields` - Field configuration for content type
- `config://node_type/{type_id}/form_display` - Form display configuration
- `config://node_type/{type_id}/view_display` - View display configuration

**Content Format**: YAML or JSON with:
- Type name, description
- Field definitions (name, type, cardinality, required, default values)
- Display modes (form/view)
- Field widget/formatter settings
- Publishing options

**Priority**: **Critical** (1.0) - Essential for understanding site structure
**Audience**: Both `user` and `assistant`
**MIME Type**: `application/x-yaml` or `application/json`

### 2.2 Vocabularies

**Purpose**: Taxonomy vocabulary configurations

**Resource Examples**:
- `config://vocabulary/list` - All vocabularies
- `config://vocabulary/{vocab_id}` - Specific vocabulary configuration
- `config://vocabulary/{vocab_id}/fields` - Fields attached to vocabulary

**Content Format**: YAML/JSON with:
- Vocabulary name, description
- Hierarchy settings
- Field definitions

**Priority**: **High** (0.8)
**Audience**: Both `user` and `assistant`

### 2.3 View Modes & Form Modes

**Purpose**: Display/form configurations for entities

**Resource Examples**:
- `config://view_mode/{entity_type}/list` - View modes for entity type
- `config://view_mode/{entity_type}/{mode_id}` - Specific view mode
- `config://form_mode/{entity_type}/list` - Form modes for entity type

**Content Format**: YAML/JSON with:
- Mode ID, label
- Enabled status
- Target entity type

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

### 2.4 Views

**Purpose**: Dynamic content listings and displays

**Resource Examples**:
- `config://view/list` - All views
- `config://view/{view_id}` - Complete view configuration
- `config://view/{view_id}/display/{display_id}` - Specific display
- `config://view/{view_id}/preview` - Preview of view output

**Content Format**: YAML/JSON with:
- View description, base table
- Display configurations (page, block, REST export, etc.)
- Filters, sorts, contextual filters
- Field configurations
- Relationships
- Pager settings

**Priority**: **High** (0.9) - Views are central to Drupal's power
**Audience**: Both `user` and `assistant`

### 2.5 Image Styles

**Purpose**: Image transformation pipelines

**Resource Examples**:
- `config://image_style/list` - All image styles
- `config://image_style/{style_id}` - Specific style with effects

**Content Format**: YAML/JSON with:
- Style name
- Effects chain (scale, crop, rotate, etc.)
- Effect parameters

**Priority**: **Low** (0.4)
**Audience**: `assistant`

### 2.6 Text Formats & Filters

**Purpose**: Input filter configurations

**Resource Examples**:
- `config://text_format/list` - All text formats
- `config://text_format/{format_id}` - Specific format with filters

**Content Format**: YAML/JSON with:
- Format name, roles
- Filter plugins and settings
- Filter order

**Priority**: **Medium** (0.5)
**Audience**: `assistant`

### 2.7 Roles & Permissions

**Purpose**: Access control configuration

**Resource Examples**:
- `config://role/list` - All user roles
- `config://role/{role_id}` - Specific role
- `config://role/{role_id}/permissions` - Permissions for role
- `config://permission/list` - All available permissions

**Content Format**: YAML/JSON with:
- Role ID, label, weight
- Permissions list
- Is admin flag

**Priority**: **High** (0.7) - Important for understanding access control
**Audience**: `assistant`
**Security Note**: May need to restrict based on user permissions

### 2.8 Field Storage & Instance Configuration

**Purpose**: Field definitions across entities

**Resource Examples**:
- `config://field_storage/{entity_type}/list` - Field storage configs
- `config://field_storage/{entity_type}/{field_name}` - Specific field storage
- `config://field/{entity_type}/{bundle}/list` - Fields on a bundle
- `config://field/{entity_type}/{bundle}/{field_name}` - Field instance config

**Content Format**: YAML/JSON with:
- Field type, cardinality
- Storage settings
- Allowed values (for list fields)
- Target bundles (for entity reference)
- Required, default value
- Help text

**Priority**: **Critical** (0.95) - Essential for understanding data model
**Audience**: Both `user` and `assistant`

---

## 3. Contributed Module Resources

Popular contrib modules with rich data structures.

### 3.1 Webform Module

**Purpose**: Form builder and submission manager

**Resource Examples**:
- `drupal://webform/list` - All webforms
- `drupal://webform/{webform_id}` - Webform configuration
- `drupal://webform/{webform_id}/elements` - Form element structure
- `drupal://webform/{webform_id}/submissions` - Form submissions (with privacy filters)
- `drupal://webform/{webform_id}/submission/{sid}` - Specific submission
- `drupal://webform/{webform_id}/handlers` - Submission handlers
- `drupal://webform/{webform_id}/results` - Aggregated results/statistics

**Content Format**: YAML/JSON with:
- Form title, description
- Element definitions (fields, layout, validation)
- Submission settings
- Handlers (email, save to database, etc.)
- Access controls

**Priority**: **High** (0.85) - Very popular module
**Audience**: Both `user` and `assistant`
**Security Note**: Submissions contain user data - strict access controls required

**Why This Matters**:
- Understanding form structure helps AI suggest improvements
- Access to submissions enables data analysis
- Handler configuration shows integration points

### 3.2 Search API Module

**Purpose**: Search framework with indexes and servers

**Resource Examples**:
- `drupal://search_api/server/list` - All search servers
- `drupal://search_api/server/{server_id}` - Server configuration
- `drupal://search_api/index/list` - All search indexes
- `drupal://search_api/index/{index_id}` - Index configuration
- `drupal://search_api/index/{index_id}/fields` - Indexed fields
- `drupal://search_api/index/{index_id}/processors` - Data processors
- `drupal://search_api/index/{index_id}/datasources` - Data sources

**Content Format**: YAML/JSON with:
- Server backend (Solr, Elasticsearch, Database)
- Server connection settings
- Index status, item count
- Field mappings and boosts
- Processor configurations
- Datasource configurations

**Priority**: **High** (0.8) - Important for understanding site search
**Audience**: `assistant`

**Why This Matters**:
- Understanding search configuration helps troubleshoot search issues
- Field boost values explain search relevance
- Processor pipeline affects search results

### 3.3 Paragraphs Module

**Purpose**: Component-based content modeling

**Resource Examples**:
- `drupal://paragraphs/type/list` - All paragraph types
- `drupal://paragraphs/type/{type_id}` - Paragraph type configuration
- `drupal://paragraphs/type/{type_id}/fields` - Fields on paragraph type
- `drupal://paragraphs/{pid}` - Specific paragraph entity
- `drupal://paragraphs/node/{nid}` - All paragraphs on a node

**Content Format**: JSON with:
- Paragraph type name, description
- Field definitions
- Behavior settings
- Parent entity information
- Content values

**Priority**: **Medium** (0.7)
**Audience**: Both `user` and `assistant`

**Why This Matters**:
- Paragraphs define reusable components
- Understanding paragraph structure helps with content modeling
- Shows relationships between content and components

### 3.4 Layout Builder

**Purpose**: Visual page layout system

**Resource Examples**:
- `drupal://layout/{entity_type}/{entity_id}` - Layout for specific entity
- `drupal://layout/defaults/{entity_type}/{bundle}` - Default layout
- `drupal://layout/{layout_id}/sections` - Layout sections
- `drupal://layout/{layout_id}/components` - Layout components/blocks

**Content Format**: JSON with:
- Section definitions
- Layout plugin IDs
- Component (block) configurations
- Region assignments
- Context information

**Priority**: **Medium** (0.65)
**Audience**: `assistant`

**Why This Matters**:
- Layout Builder creates dynamic page structures
- Understanding layouts helps troubleshoot display issues
- Shows component reuse patterns

### 3.5 Field Group Module

**Purpose**: Grouping and organizing fields

**Resource Examples**:
- `config://field_group/{entity_type}/{bundle}/list` - Field groups on bundle
- `config://field_group/{entity_type}/{bundle}/{group_id}` - Specific field group

**Content Format**: YAML/JSON with:
- Group label, format (fieldset, tab, accordion, etc.)
- Child fields
- Formatter settings
- Weight, position

**Priority**: **Low** (0.5)
**Audience**: `assistant`

### 3.6 Pathauto Module

**Purpose**: Automatic URL alias generation

**Resource Examples**:
- `config://pathauto/pattern/list` - All URL patterns
- `config://pathauto/pattern/{pattern_id}` - Specific pattern
- `drupal://pathauto/aliases/{entity_type}` - Generated aliases

**Content Format**: YAML/JSON with:
- Pattern template (tokens)
- Entity type, bundles
- Selection criteria
- Pattern weight/priority

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

### 3.7 Metatag Module

**Purpose**: SEO metadata management

**Resource Examples**:
- `config://metatag/defaults/list` - Default metatag configurations
- `config://metatag/{entity_type}/{bundle}` - Metatags for bundle
- `drupal://metatag/{entity_type}/{entity_id}` - Metatags for entity

**Content Format**: YAML/JSON with:
- Meta tag definitions (title, description, og:*, twitter:*, etc.)
- Token patterns
- Default values

**Priority**: **Medium** (0.65)
**Audience**: Both `user` and `assistant`

---

## 4. Site Architecture & Metadata Resources

Higher-level resources that describe the Drupal site itself.

### 4.1 Module List

**Purpose**: Installed and enabled modules

**Resource Examples**:
- `drupal://system/module/list` - All modules with status
- `drupal://system/module/enabled` - Only enabled modules
- `drupal://system/module/{module_id}` - Module info

**Content Format**: JSON with:
- Module name, description
- Version, package
- Dependencies
- Status (enabled/disabled)
- Schema version

**Priority**: **Critical** (0.95) - Essential for understanding capabilities
**Audience**: Both `user` and `assistant`

### 4.2 Theme Information

**Purpose**: Active themes and theme configuration

**Resource Examples**:
- `drupal://system/theme/list` - All themes
- `drupal://system/theme/active` - Active theme
- `drupal://system/theme/{theme_id}` - Theme configuration
- `drupal://system/theme/{theme_id}/regions` - Theme regions
- `drupal://system/theme/{theme_id}/libraries` - CSS/JS libraries

**Content Format**: JSON/YAML with:
- Theme name, version
- Base theme
- Regions
- Breakpoints
- Libraries

**Priority**: **High** (0.75)
**Audience**: `assistant`

### 4.3 Route Definitions

**Purpose**: All available routes/paths in the system

**Resource Examples**:
- `drupal://routing/list` - All routes
- `drupal://routing/{route_name}` - Specific route
- `drupal://routing/paths` - All path patterns
- `drupal://routing/admin` - Admin routes only

**Content Format**: JSON with:
- Route name, path pattern
- Controller/form class
- Requirements (permissions, parameters)
- Defaults
- Options

**Priority**: **High** (0.8) - Important for understanding site structure
**Audience**: `assistant`

### 4.4 Entity Type Definitions

**Purpose**: Schema for all entity types

**Resource Examples**:
- `drupal://entity_type/list` - All entity types
- `drupal://entity_type/{entity_type_id}` - Specific entity type definition
- `drupal://entity_type/{entity_type_id}/bundles` - Bundles for entity type

**Content Format**: JSON with:
- Entity type ID, class
- Base table, revision table
- Entity keys (id, label, uuid, etc.)
- Handler classes
- Admin permissions
- Bundle entity type

**Priority**: **Critical** (0.95) - Fundamental to understanding data model
**Audience**: `assistant`

### 4.5 Database Schema

**Purpose**: Database table structures

**Resource Examples**:
- `drupal://database/schema` - Full database schema
- `drupal://database/table/{table_name}` - Specific table schema
- `drupal://database/tables/entity` - Entity tables only
- `drupal://database/tables/config` - Config tables only

**Content Format**: JSON with:
- Table name, description
- Columns (name, type, length, null, default)
- Primary key
- Indexes
- Foreign keys

**Priority**: **Medium** (0.65)
**Audience**: `assistant`

### 4.6 Site Configuration

**Purpose**: Global site settings

**Resource Examples**:
- `config://system.site` - Site name, slogan, email, etc.
- `config://system.performance` - Cache, aggregation settings
- `config://system.logging` - Error logging configuration
- `config://system.date` - Date/time configuration

**Content Format**: YAML/JSON with configuration values

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

### 4.7 Configuration Export

**Purpose**: Full site configuration as YAML

**Resource Examples**:
- `config://export/full` - Full config export (tarball or directory)
- `config://export/{config_name}` - Single config item

**Content Format**: YAML files

**Priority**: **High** (0.8) - Useful for site migrations
**Audience**: `assistant`

---

## 5. Advanced & Creative Resources

Innovative resource ideas that provide unique value.

### 5.1 Content Relationships

**Purpose**: Graph of entity relationships

**Resource Examples**:
- `drupal://graph/node/{nid}` - All entities referenced by a node
- `drupal://graph/node/{nid}/reverse` - All entities referencing this node
- `drupal://graph/entity/{entity_type}/{entity_id}` - Entity relationship graph

**Content Format**: JSON with:
- Node graph structure
- Reference types (entity reference, paragraph, media, taxonomy)
- Depth levels
- Bidirectional references

**Priority**: **High** (0.75) - Unique insight into content relationships
**Audience**: `assistant`

**Why This Matters**:
- Helps AI understand content dependencies
- Identifies orphaned content
- Shows content reuse patterns

### 5.2 Field Usage Statistics

**Purpose**: Where and how fields are used

**Resource Examples**:
- `drupal://field/usage/{field_name}` - Field usage across bundles
- `drupal://field/unused` - Unused fields
- `drupal://field/statistics` - Field population statistics

**Content Format**: JSON with:
- Field name, type
- Bundles using field
- Population percentage
- Most common values (for list fields)

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

### 5.3 Content Audit

**Purpose**: Content quality and completeness

**Resource Examples**:
- `drupal://audit/content/incomplete` - Nodes with missing required fields
- `drupal://audit/content/old` - Old unpublished content
- `drupal://audit/content/duplicates` - Potential duplicate content
- `drupal://audit/accessibility` - Accessibility issues

**Content Format**: JSON with issue lists and recommendations

**Priority**: **Medium** (0.65)
**Audience**: Both `user` and `assistant`

### 5.4 Permission Matrix

**Purpose**: Visual permission grid

**Resource Examples**:
- `drupal://permission/matrix` - Full permission matrix (roles × permissions)
- `drupal://permission/matrix/{role_id}` - Permissions for specific role

**Content Format**: JSON with:
- Roles (columns)
- Permissions (rows)
- Boolean matrix

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

### 5.5 Change Log / Revisions

**Purpose**: Historical changes to content/config

**Resource Examples**:
- `drupal://revision/{entity_type}/{entity_id}` - Revision history
- `drupal://config/changes` - Configuration change log
- `drupal://revision/{entity_type}/{entity_id}/diff/{vid1}/{vid2}` - Diff between revisions

**Content Format**: JSON with:
- Revision ID, timestamp
- Author
- Log message
- Changed fields (diff)

**Priority**: **Medium** (0.6)
**Audience**: `assistant`

### 5.6 Workflow States

**Purpose**: Content moderation and workflow

**Resource Examples**:
- `drupal://workflow/list` - All workflows
- `drupal://workflow/{workflow_id}` - Workflow states and transitions
- `drupal://workflow/{workflow_id}/content/{state}` - Content in specific state

**Content Format**: JSON with:
- Workflow states
- Allowed transitions
- Transition permissions
- Content counts per state

**Priority**: **Medium** (0.65)
**Audience**: Both `user` and `assistant`

### 5.7 Cache Tags & Contexts

**Purpose**: Understanding cache architecture

**Resource Examples**:
- `drupal://cache/tags/{tag}` - What's cached with this tag
- `drupal://cache/contexts` - All cache contexts
- `drupal://cache/bins` - Cache bins and statistics

**Content Format**: JSON with:
- Cache tag/context
- Affected items
- Cache bins
- Statistics

**Priority**: **Low** (0.4) - Advanced/developer-focused
**Audience**: `assistant`

### 5.8 API Documentation

**Purpose**: Machine-readable API docs

**Resource Examples**:
- `drupal://api/services` - All Drupal services
- `drupal://api/service/{service_id}` - Service definition
- `drupal://api/hooks` - Available hooks
- `drupal://api/events` - Symfony events

**Content Format**: JSON with:
- Service ID, class
- Arguments
- Tags
- Method signatures

**Priority**: **Medium** (0.65)
**Audience**: `assistant`

---

## 6. Implementation Considerations

### 6.1 URI Scheme Design

**Recommendation**: Use `drupal://` as the primary scheme for consistency.

**Structure Pattern**:
```
drupal://{category}/{type}/{identifier}[/{sub-resource}]
```

**Examples**:
- `drupal://node/123` - Entity by ID
- `drupal://node/type/article` - Collection by type
- `drupal://config/node_type/article/fields` - Config with sub-resource
- `drupal://webform/contact/submissions` - Module-specific structure

**Alternative**: Use module-specific schemes like `webform://`, `search_api://`, but this may fragment the namespace.

### 6.2 Performance Considerations

**Pagination**:
- All list resources MUST support pagination
- Default page size: 50 items
- Include `next`/`prev` links in response

**Caching**:
- Resources should respect Drupal's cache tags
- Include `lastModified` timestamp
- Support conditional GET (ETag, Last-Modified)

**Large Resources**:
- For expensive resources (full config export, database schema), consider:
  - Streaming responses
  - Compression
  - Background generation with notification

### 6.3 Security & Access Control

**IMPORTANT**: See [Security & Permissions Framework](#security--permissions-framework) for comprehensive security analysis, threat models, and implementation requirements.

**Security-First Approach**:

All resource implementations MUST follow the security framework detailed in Section 2. Key principles:

1. **Classify Every Resource**: Assign security level (PUBLIC, RESTRICTED, PRIVILEGED, SENSITIVE, or DANGEROUS)
2. **Default Deny**: Start with no access, explicitly grant permissions
3. **Defense in Depth**: Multiple layers of security checks
4. **Audit Everything**: Log access to sensitive resources

**Authentication Layers**:

```php
// Layer 1: Transport authentication (HTTP/STDIO)
// - OAuth2 for HTTP transport
// - Session-based for STDIO with current user context

// Layer 2: Resource-level permission check
if (!$this->currentUser->hasPermission('resource_permission')) {
  throw new AccessDeniedHttpException();
}

// Layer 3: Entity-level access check
if (!$entity->access('view', $this->currentUser)) {
  throw new AccessDeniedHttpException();
}

// Layer 4: Field-level filtering (for SENSITIVE resources)
$data = $this->filterSensitiveFields($entity, $this->currentUser);
```

**Critical Security Requirements**:

1. **NEVER expose without permission check**: Every resource endpoint must validate permissions
2. **ALWAYS enable entity access checking**: Use `->accessCheck(TRUE)` in entity queries
3. **ALWAYS filter PII**: Use whitelist-based field filtering for user data
4. **ALWAYS paginate lists**: Prevent bulk enumeration attacks
5. **ALWAYS sanitize configuration**: Strip secrets, passwords, API keys
6. **ALWAYS log sensitive access**: Track access to SENSITIVE/DANGEROUS resources

**Data Filtering Strategy**:

```php
// Use whitelist approach - only expose safe fields
$safe_fields = [
  'PUBLIC' => ['id', 'title', 'created', 'changed', 'status'],
  'RESTRICTED' => ['id', 'title', 'body', 'author_uid', 'created'],
  'PRIVILEGED' => ['id', 'title', 'body', 'author', 'meta'],
];

// Never expose these field types without explicit filtering:
$dangerous_fields = [
  'password', 'pass', 'hash',
  'mail', 'email',
  'token', 'secret', 'api_key',
  'session', 'sid',
  'ip_address', 'hostname',
];
```

**Rate Limiting**:
- Implement rate limits to prevent enumeration abuse
- Per-user quotas (100 requests/hour for lists, 1000/hour for individual resources)
- Throttle expensive operations (views, search, bulk exports)
- Use Drupal's flood control or custom rate limiting service

**Resource Exclusion Configuration**:

Allow site administrators to exclude resources from MCP exposure:

```php
// Configuration option to disable specific resources
$config = $this->configFactory->get('mcp_server.settings');
$excluded_resources = $config->get('excluded_resources') ?? [];

if (in_array($resource_uri, $excluded_resources)) {
  throw new AccessDeniedHttpException('Resource disabled by site configuration');
}
```

**Security Headers**:

All MCP Resource responses should include appropriate security headers:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `Content-Security-Policy: default-src 'none'`
- `Cache-Control: private, no-cache, no-store, must-revalidate` (for sensitive resources)

**Vulnerability Disclosure**:

Document how security vulnerabilities should be reported:
- Provide security contact email
- Document responsible disclosure policy
- Credit security researchers
- Maintain security advisory process

### 6.4 Resource Metadata

**Priority Guidelines**:
- **1.0**: Critical site structure (content types, entity types, module list)
- **0.8-0.9**: Core content and important config (nodes, views, taxonomies)
- **0.6-0.7**: Secondary entities and common modules (media, webform, blocks)
- **0.4-0.5**: Specialized or less common resources
- **0.2-0.3**: Debug/developer resources

**Audience Guidelines**:
- `user`: Resources visible in UI, relevant to content editors
- `assistant`: Technical resources, configuration, debugging info
- Both: Resources valuable to both humans and AI

### 6.5 MIME Types

**Recommended MIME Types**:
- `application/json` - Structured entity data
- `application/x-yaml` - Configuration exports
- `text/plain` - Text content, logs
- `text/html` - Rendered content
- `application/vnd.drupal.entity+json` - Custom Drupal entity format
- `application/vnd.drupal.config+yaml` - Drupal config format

### 6.6 Change Notifications

**Subscribe to Resource Changes**:
Implement MCP's `resources/subscribe` for:
- Node updates (publish/unpublish, content changes)
- Config changes (content type modifications, view changes)
- User actions (new users, role changes)
- Module installations

**Notification Events**:
- `resource_updated`: Resource content changed
- `resource_list_changed`: New resources added/removed

### 6.7 Content Serialization

**Field Rendering**:
- Include both raw values and rendered output
- Provide multiple view modes (full, teaser, etc.)
- Support token replacement in descriptions

**Example**:
```json
{
  "uri": "drupal://node/123",
  "name": "About Our Company",
  "description": "Article published on 2025-01-15",
  "mimeType": "application/vnd.drupal.entity+json",
  "content": {
    "raw": {
      "title": "About Our Company",
      "body": {"value": "<p>We are...</p>", "format": "full_html"}
    },
    "rendered": {
      "full": "<article>...</article>",
      "teaser": "<div>...</div>"
    }
  }
}
```

---

## 7. Prioritization Recommendations

### Phase 1: Foundation (Must-Have)

**Priority: Implement First**

1. **Content Types** (`config://node_type/*`) - Essential for understanding site structure
2. **Nodes** (`drupal://node/*`) - Core content access
3. **Module List** (`drupal://system/module/*`) - Know what's available
4. **Taxonomies** (`drupal://taxonomy/*`) - Content organization
5. **Views** (`config://view/*`) - Critical display configurations
6. **Fields** (`config://field/*`) - Data model understanding

**Why**: These provide fundamental context about what the Drupal site is and how it's structured.

### Phase 2: Popular Modules (High Value)

**Priority: Implement for Common Use Cases**

1. **Webform** (`drupal://webform/*`) - Very popular, high value
2. **Search API** (`drupal://search_api/*`) - Common search infrastructure
3. **Media** (`drupal://media/*`) - Modern media management
4. **Menus** (`drupal://menu/*`) - Site navigation understanding
5. **Paragraphs** (`drupal://paragraphs/*`) - Popular content modeling
6. **Metatag** (`config://metatag/*`) - SEO importance

**Why**: These modules are widely used and provide significant value to AI assistants.

### Phase 3: Advanced Features (Nice-to-Have)

**Priority: Implement for Power Users**

1. **Layout Builder** (`drupal://layout/*`) - Modern page building
2. **Entity Relationships** (`drupal://graph/*`) - Advanced analysis
3. **Workflow States** (`drupal://workflow/*`) - Content moderation
4. **Content Audit** (`drupal://audit/*`) - Quality insights
5. **Permissions Matrix** (`drupal://permission/matrix`) - Access control visualization
6. **API Documentation** (`drupal://api/*`) - Developer support

**Why**: These provide advanced capabilities for sophisticated use cases.

### Phase 4: Developer Tools (Specialized)

**Priority: Implement for Developers**

1. **Database Schema** (`drupal://database/schema`)
2. **Routes** (`drupal://routing/*`)
3. **Cache Information** (`drupal://cache/*`)
4. **Configuration Export** (`config://export/*`)

**Why**: Valuable for developers and debugging, but not needed for most users.

---

## 8. Resource Template Patterns

Resource Templates use RFC 6570 URI templates for parameterized access.

### Common Patterns

**Entity by ID**:
```
drupal://node/{nid}
drupal://user/{uid}
drupal://taxonomy/term/{tid}
drupal://media/{mid}
```

**Entity by Bundle**:
```
drupal://node/type/{bundle}
drupal://media/type/{media_type}
```

**Config by Machine Name**:
```
config://node_type/{type_id}
config://view/{view_id}
config://vocabulary/{vocab_id}
```

**Nested Resources**:
```
drupal://node/{nid}/revisions
drupal://webform/{webform_id}/submissions
config://view/{view_id}/display/{display_id}
```

**Filtered Collections**:
```
drupal://node/status/{status}  // published|unpublished
drupal://user/role/{role_id}
drupal://media/unused
```

### Auto-completion Support

For templates, implement the MCP completion API to:
- Suggest valid `{nid}` values (recently edited nodes)
- Suggest `{bundle}` values (all content types)
- Suggest `{view_id}` values (all view IDs)

This enables AI assistants to discover available resources dynamically.

---

## 9. Success Metrics

### How to Measure Value

**Adoption Metrics**:
- Number of resources accessed per session
- Most frequently accessed resource types
- User vs assistant audience usage

**Performance Metrics**:
- Average response time per resource type
- Cache hit rates
- Error rates

**Value Metrics**:
- AI assistant task completion success rates
- User satisfaction scores
- Reduced time to accomplish tasks

### Example Use Cases

**Content Editing**:
- AI assistant accesses content type schema to validate field requirements
- Suggests improvements based on SEO metatag configuration
- Identifies related content via entity relationships

**Site Building**:
- AI reviews view configurations to troubleshoot display issues
- Analyzes permission matrix to identify security gaps
- Suggests webform improvements based on submission patterns

**Development**:
- AI examines route definitions to suggest API endpoints
- Reviews module list to recommend compatible modules
- Analyzes database schema for optimization opportunities

---

## 10. Conclusion

This document identifies **100+ potential MCP Resources** spanning:
- **Drupal Core**: Nodes, users, taxonomies, media, comments, menus, blocks
- **Configuration**: Content types, views, fields, vocabularies, roles, permissions
- **Contrib Modules**: Webform, Search API, Paragraphs, Layout Builder, Metatag
- **Site Architecture**: Modules, themes, routes, entity types, database schema
- **Advanced**: Relationships, audits, workflows, API documentation

### Resource Summary by Category

| Category | Count | Priority Range | Examples |
|----------|-------|----------------|----------|
| **Core Content Entities** | 8 | 0.4 - 0.9 | Nodes, Users, Taxonomy, Media |
| **Configuration Entities** | 8 | 0.4 - 1.0 | Content Types, Views, Fields, Roles |
| **Contrib Module Resources** | 7 modules | 0.5 - 0.85 | Webform, Search API, Paragraphs |
| **Site Architecture** | 7 | 0.6 - 0.95 | Module List, Routes, Entity Types |
| **Advanced Resources** | 8 | 0.4 - 0.75 | Relationship Graphs, Audits, Workflows |
| **Total Unique Resources** | 100+ | 0.2 - 1.0 | Across all categories |

### Implementation ROI

**High ROI Resources** (implement first for maximum value):
- Content Types - 1.0 priority (essential for understanding structure)
- Entity Type Definitions - 0.95 priority (fundamental data model)
- Module List - 0.95 priority (know site capabilities)
- Nodes - 0.9 priority (primary content)
- Views - 0.9 priority (display logic)

**Quick Wins** (easy to implement, high value):
- Module list (simple service call)
- Content type configuration (config entities)
- Taxonomy vocabularies and terms (entity queries)
- Menu structures (entity tree)

### Key Recommendations

1. **Security First** - Review the [Security & Permissions Framework](#security--permissions-framework) before implementing any resource
2. **Classify Every Resource** - Assign security level (PUBLIC, RESTRICTED, PRIVILEGED, SENSITIVE, DANGEROUS) before implementation
3. **Mandatory Permission Checks** - Every resource must validate user permissions and entity access
4. **Filter PII Aggressively** - Use whitelist-based field filtering for all user data and webform submissions
5. **Never Expose DANGEROUS Resources** - Do NOT implement database schema, full config exports, or resources containing credentials
6. **Start with Phase 1** (content types, nodes, modules, taxonomies) to establish foundation - but only PUBLIC/RESTRICTED resources
7. **Use `drupal://` URI scheme** for consistency
8. **Implement rate limiting and pagination** - Prevent enumeration attacks
9. **Audit and log sensitive access** - Track access to SENSITIVE/PRIVILEGED resources
10. **Allow resource exclusion** - Let site administrators disable specific resources
11. **Use priority metadata** to help AI assistants focus on important resources
12. **Provide both raw and rendered content** where applicable (after security filtering)

### Next Steps

1. **Security Review** - Conduct security audit of proposed resources with security team
2. **Classify Resources** - Assign security levels to all Phase 1 resources before implementation
3. Review and prioritize this list based on project goals AND security constraints
4. **Create Security Implementation Guide** - Detailed technical specification for secure resource implementation
5. Create technical specification for Phase 1 resources (PUBLIC and RESTRICTED only initially)
6. Design plugin architecture for resource providers with built-in security controls
7. **Implement Security Layer** - Permission checks, field filtering, rate limiting, audit logging
8. Implement base resource system with security framework
9. **Penetration Testing** - Test for enumeration, disclosure, and access control bypasses
10. Add contrib module integrations (prioritize RESTRICTED/PUBLIC resources)
11. Test with real AI assistants in controlled environment
12. **Monitor Security Logs** - Watch for suspicious access patterns
13. Iterate based on usage patterns and security findings

### Security Advisory

**WARNING**: Implementing MCP Resources without proper security controls can expose:
- Personally Identifiable Information (PII) of users
- Business logic and proprietary workflows
- System architecture aiding attackers
- Software versions with known vulnerabilities
- Database structure and internal APIs
- Unpublished or private content

**Before implementing any resource**:
1. Read the [Security & Permissions Framework](#security--permissions-framework) in full
2. Classify the resource's security level
3. Implement all mandatory security requirements
4. Test with non-admin users to verify access controls
5. Enable audit logging for the resource
6. Consider data privacy regulations (GDPR, CCPA, etc.)

By implementing these MCP Resources, Drupal sites will become significantly more accessible and understandable to AI assistants, enabling powerful new workflows for content management, site building, and development.
