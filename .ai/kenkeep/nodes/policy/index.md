# kenkeep Index: policy

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

> This index only orients you; leaves hold the durable guidance. Open at least one relevant leaf before acting.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Beta ships config update hooks but no code or API compatibility layers**](practice-no-bc-layers-pre-release.md) to learn about: 2.x is in beta: a change that alters shipped config or its schema must carry a post_update hook for existing sites; code and API changes carry no BC shims, deprecations, or migrations. #policy #release #compatibility
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) to learn about: Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation. #security #mcp-sdk #policy

## Components (what exists)
_None yet._

## By topic

### #policy
- Open [**Beta ships config update hooks but no code or API compatibility layers**](practice-no-bc-layers-pre-release.md) — 2.x is in beta: a change that alters shipped config or its schema must carry a post_update hook for existing sites; code and API changes carry no BC shims, deprecations, or migrations.
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #compatibility
- Open [**Beta ships config update hooks but no code or API compatibility layers**](practice-no-bc-layers-pre-release.md) — 2.x is in beta: a change that alters shipped config or its schema must carry a post_update hook for existing sites; code and API changes carry no BC shims, deprecations, or migrations.
### #mcp-sdk
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #release
- Open [**Beta ships config update hooks but no code or API compatibility layers**](practice-no-bc-layers-pre-release.md) — 2.x is in beta: a change that alters shipped config or its schema must carry a post_update hook for existing sites; code and API changes carry no BC shims, deprecations, or migrations.
### #security
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
- Open [**Validate completion values for correctness, not prompt-injection defense**](../prompts/practice-validate-completion-values-for-correctness-not-prompt-injection-defense.md) — Completion-provider validation enforces allowed argument values for data integrity; it is not a prompt-injection security control.