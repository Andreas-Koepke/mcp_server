# AGENTS.md

**CRITICAL**: this module is in beta. Ship a `hook_post_update_NAME()` for any change to shipped config or its schema so existing sites match a fresh install. Do not add backwards compatibility layers or migrations for code or API changes; those carry no guarantees until the first stable release.

## Build/Test Commands

- **Run all tests**: `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/` — PHPUnit recurses the whole module.
- **Run single test**: `cd /var/www/html && vendor/bin/phpunit --filter TestClassName web/modules/contrib/mcp_server/`
- **Lint code**: `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
- **Static analysis**: `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
- **Clear cache**: `cd /var/www/html && vendor/bin/drush cache:rebuild`

## Code Style

- **Strict types**: Always use `declare(strict_types=1);`
- **Classes**: Prefer `final` classes; use constructor property promotion with `readonly` where possible
- **Variables**: `snake_case` for locals/parameters, `lowerCamelCase` for class properties
- **Guard clauses**: Use early returns to reduce nesting; avoid deep conditionals
- **Array operations**: Use `array_filter()`, `array_map()`, `array_reduce()` over `foreach` with conditionals
- **Type hints**: Full type declarations; avoid `@var` comments (use conditionals for refinement)
- **Comments**: Explain _why_, not _what_ or _how_; 80-char limit in comments
- **Getters/Setters**: Avoid; use `public readonly` for read-only, `public` for read-write
- **Data objects**: Favor plain data objects over keyed arrays for better DX
- **Error handling**: Use specific exception classes; never suppress errors in production code
- **Testing**: Test business logic only, not framework features; green tests must mean working code

**CRITICAL**: NEVER use `eval()` or have the code generate strings with code during runtime in order to integrate with `mcp/sdk` or for any other purpose.

## Changing the mcp/sdk constraint

`composer.json` lists each supported `mcp/sdk` minor explicitly, such as
`^0.8 || ^0.9`, because the SDK ships BC breaks in every 0.x minor. CI tests
the newest allowed release in the `composer` job, the floor in
`composer (lowest SDK)`, and the SDK's unreleased `main` branch in
`composer (next SDK)`.

When you raise the floor, update the pinned minor in `composer (lowest SDK)`
in `.gitlab-ci.yml` in the same MR:

```yaml
    - composer update mcp/sdk --with mcp/sdk:^0.9
```

If you forget, the job fails because the old minor conflicts with the new
constraint. Adding a new minor at the top of the range doesn't change the job.

## Testing Philosophy

### Core Principle

**Test what your module does, not what the framework does.**

If a test would pass or fail regardless of your module's code, it's testing the framework, not your module. Framework tests belong in the framework's test suite.

### Scope Guidelines

**Test module-specific logic:**

- Custom validation, computation, or transformation logic written in this module
- Integration between services where module-specific behavior occurs
- Business rules and workflows unique to this module's purpose

**Do NOT test framework behavior:**

- Base class functionality inherited from framework parent classes
- Standard framework APIs that work the same way for all modules
- Language features or standard library behavior
- Framework subsystems (storage, cache, routing, etc.) that aren't modified by this module

**Ask yourself:** "If the framework implementation changes but maintains the same contract, would this test still be relevant to my module?" If no, you're testing the framework.

### Performance Considerations

Expensive test setup (database, HTTP stack, full bootstrap) should be minimized:

- Consolidate test scenarios to reduce expensive setup repetition
- Prefer helper methods over additional test methods when they share expensive setup
- Only allow ONE Functional and FunctionalJavaScript test per module.
- Only allow ONE test function for each Functional and FunctionalJavaScript test classes. Use helper methods inside.

# Project management
This is a Drupal module that uses the new GitLab Issues and GitLab MRs. Do not use `drupalorg-cli` to get issue information for this module (mcp_server), instead use the `glab` cli.

## Issue label management

Drupal.org migrated issue metadata from dedicated fields to GitLab scoped labels.
Each issue should carry exactly one label per scope (`category::`, `priority::`,
`state::`, version) when the scope applies. Use `glab issue edit <id> --label
"<label>" --unlabel "<old-label>"` to transition an issue between states.

Scoped labels in use on this project:

- **`category::`** — issue type. One of `bug`, `feature`, `plan`, `support`, `task`.
- **`priority::`** — one of `critical`, `major`, `normal`, `minor`.
- **`state::`** — workflow state. One of `accepted`, `needsWork`, `needsReview`,
  `rtbc`, `fixed`, `closed`, `postponed`, `toBePorted`.
- **`why::`** — closure reason when applicable. One of `duplicate`, `needsInfo`,
  `cannotReproduce`.
- **Version** — target branch: `v1.x-dev`, `v2.x-dev`.

Workflow conventions that no longer have dedicated fields:

- **Needs Work / Needs Review** are signalled primarily by the merge request's
  draft vs. ready state, not by labels. Apply `state::needsWork` or
  `state::needsReview` on the issue only when the discussion has stalled outside
  the MR (e.g. design questions raised in issue comments).
- **RTBC** has no native equivalent. Apply `state::rtbc` once the MR has the
  required approvals and is ready for a maintainer to merge.
- **Fixed / Closed** — set `state::fixed` when the MR merges; the issue auto-closes
  if the MR description uses `Closes #<id>`.

Cross-references:

- Inside this GitLab project: `#123` for issues, `!45` for MRs.
- From Drupal.org to GitLab (or vice versa): use the full URL.
- The legacy `[#123]` syntax only resolves on Drupal.org pages; do not use it in
  GitLab issues, MRs, or commit messages.

## Commit messages
Use the new commit message format. This is the typical 50/72 conventional commit message with a credit byline. Example:

```
feat: #3585864 Ensure plugin IDs are compliant with MCP

Restrict the dot derivative separator to plugin types whose IDs
reach the MCP wire

By: e0ipso
```

<!-- >>> kenkeep:kk-index >>> -->
You are required to load [.ai/kenkeep/ENTRY.md](.ai/kenkeep/ENTRY.md), the small curated entry catalog for this repo. Enter there and descend using progressive disclosure principles.

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.
<!-- <<< kenkeep:kk-index <<< -->
