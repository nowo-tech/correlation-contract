# Contributing

Thanks for helping. This package is deliberately tiny: a value object, one interface, its null implementation, a
context value object, header names and an optional Messenger stamp, with no dependencies beyond PHP.

## Table of contents

- [What belongs here](#what-belongs-here)
- [Getting started](#getting-started)
- [Quality gates](#quality-gates)
- [Backward compatibility](#backward-compatibility)
- [Commits and pull requests](#commits-and-pull-requests)
- [Cursor Agent chat](#cursor-agent-chat)

## What belongs here

Only what consuming packages and the host integration must agree on: the id format, the provider port, header names
and the Messenger stamp. Provider implementations (HTTP listeners, Messenger middleware, console listeners) live in
the host's integration.

If a change would add a `require` entry, it is almost certainly in the wrong repository. Only `src/Messenger/` may
name `symfony/messenger` (a test enforces it).

## Getting started

```bash
make setup-hooks     # once: installs .githooks (commit-msg strips AI co-author trailers, REQ-GIT-001)
make up              # PHP 8.2 dev container (Docker)
make qa              # cs-check + phpstan + test
make release-check   # the full chain before a release (REQ-MAKE-002)
```

Without Docker, the same gates run with `composer install && composer qa`.

## Quality gates

- `composer cs-check` / `composer cs-fix` — PHP-CS-Fixer.
- `composer phpstan` — level 8, empty `ignoreErrors`, FrankenPHP rulesets.
- `composer test` — PHPUnit; `composer test-coverage-100` must stay at 100% (CI enforces lines and methods).
- `composer rector-dry` — Rector, no pending changes.
- `composer igor` — Igor worker-state audit (REQ-CS-008).
- `composer validate --strict` and `composer audit`.

CI runs the tests on PHP 8.2–8.6 plus PHPStan and the style check; all must pass.

## Backward compatibility

Every element here is public API for packages released independently of this one. From 1.0:

- Adding a method to `CorrelationIdProviderInterface` is a **major** change: every implementation breaks.
- Changing the id format (narrowing or widening it), a header name, or the worker-mode rules is a major change.
- Removing or renaming anything, or adding a required constructor argument, is a major change.

During 0.x such changes go into a minor release with an UPGRADING note.

## Commits and pull requests

- Conventional commit subjects (`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`).
- No AI co-author trailers of any kind (REQ-GIT-001). Run `make setup-hooks` before your first commit, and
  `make check-no-cursor-coauthor` after the release commit and **before** `git push`. If the check or CI fails, run
  `make strip-cursor-coauthor-from-history` (it rewrites local history), see [GitHub Actions CI](GITHUB_CI.md).
- One topic per pull request, with the changelog entry in the same pull request.
- `main` is protected: pull request plus green CI, no force-push, no deletion (REQ-GIT-002).

## Cursor Agent chat

Submit with **Ctrl+Enter** (macOS: **⌘+Enter**) so Enter inserts a newline, and queue follow-up messages instead of
interrupting the running agent:

```json
{
  "cursor.composer.queueMessageDefaultBehavior": "queue"
}
```
