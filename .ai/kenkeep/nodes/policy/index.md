---
schema_version: 2
nodes_hash: 'sha256:bdafc19b716406b57fd8c1825cfb0811f689df9ddbaad7377b542195647e2c03'
node_count: 2
summary: >-
  Project policies such as no BC layers and no runtime code generation; read
  when considering compatibility or security policy
---
# kenkeep Index: policy

↑ Parent: [kenkeep](../index.md)

> kenkeep navigation: the injected body above is the root index node, the top-level catalog of branches and root-level leaves. Do not expect the whole knowledge base here; descend on demand. Read the root index node, pick one or more branches whose intent and tags match your task (several branches can be relevant), and read those branch `index.md` nodes. Descend further only where the task needs it, opening only the leaves you have confirmed are relevant. Follow each leaf's `relates_to` and `depends_on` cross edges to reach related leaves in other branches. You decide how deep to go per branch.

## Subfolders
_None._

## Conventions (how we build)
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) to learn about: Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations. #policy #release #compatibility
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) to learn about: Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation. #security #mcp-sdk #policy

## Components (what exists)
_None yet._

## By topic

### #policy
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) — Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations.
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #compatibility
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) — Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations.
### #mcp-sdk
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
### #release
- Open [**Do not add backwards compatibility layers or migrations**](practice-no-bc-layers-pre-release.md) — Module is in active development and unreleased; solutions must not include BC shims or upgrade migrations.
### #security
- Open [**Never use eval() or generate code strings at runtime**](practice-no-eval-or-runtime-code-strings.md) — Integration with mcp/sdk (or anything else) must not rely on eval() or runtime string-to-code generation.
