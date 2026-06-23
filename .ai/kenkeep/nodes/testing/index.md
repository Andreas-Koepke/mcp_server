---
schema_version: 2
nodes_hash: 'sha256:e65685f0b1ffb6d3ca1490be4487fefc533630b913679fce0285983fb9679c72'
node_count: 3
summary: >-
  Test commands, scope, and functional-test budget; read when adding tests or
  changing test strategy
---
# kenkeep Index: testing

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) to learn about: One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods. #testing #performance #functional
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) to learn about: Standard commands all run from /var/www/html and point vendor tools at the module path. #tooling #testing #workflow
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) to learn about: If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here. #testing #philosophy #scope

## Components (what exists)
_None yet._

## By topic

### #testing
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) — Standard commands all run from /var/www/html and point vendor tools at the module path.
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #functional
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
### #performance
- Open [**Cap Functional and FunctionalJavaScript tests aggressively**](practice-functional-test-budget.md) — One Functional and one FunctionalJavaScript test class per module, each with a single test function and helper methods.
- Open [**Keep getResources() cheap; defer work to getResourceContent()**](../resources/practice-keep-getresources-cheap.md) — getResources() runs on every resources/list call; do enumeration only and push content generation into getResourceContent().
### #philosophy
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #scope
- Open [**mcp_server companion projects**](../architecture/map-companion-projects.md) — Optional functionality ships as separate projects: Admin UI, Tool API bridge, OAuth2, Examples.
- Open [**mcp_server core scope and dependencies**](../architecture/map-mcp-server-core-scope.md) — Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No Drupal module deps; requires only php + mcp/sdk.
- Open [**Test what the module does, not what the framework does**](practice-test-module-not-framework.md) — If a test would pass or fail regardless of this module's code, it belongs in the framework's test suite, not here.
### #tooling
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) — Standard commands all run from /var/www/html and point vendor tools at the module path.
- Open [**Use glab (not drupalorg-cli) for mcp_server issues**](../gitlab/practice-use-glab-not-drupalorg-cli.md) — This module's issues live on GitLab; fetch and edit them with the glab CLI.
### #workflow
- Open [**Use glab (not drupalorg-cli) for mcp_server issues**](../gitlab/practice-use-glab-not-drupalorg-cli.md) — This module's issues live on GitLab; fetch and edit them with the glab CLI.
- Open [**Run tests, lint, and static analysis from the Drupal docroot**](practice-build-test-commands.md) — Standard commands all run from /var/www/html and point vendor tools at the module path.
- Open [**Apply exactly one scoped label per scope on issues**](../gitlab/practice-scoped-issue-labels.md) — Drupal.org migrated metadata to GitLab scoped labels; transition issues with glab issue edit --label/--unlabel.
