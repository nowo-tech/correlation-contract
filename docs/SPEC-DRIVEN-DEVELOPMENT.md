# Spec-driven development

## Table of contents

- [Layers](#layers)
- [User stories](#user-stories)
- [Validation](#validation)

## Layers

1. **Product behaviour** — what `nowo-tech/correlation-contract` guarantees: the README (format, headers,
   worker-mode rules) and [USAGE.md](USAGE.md). PHPUnit and PHPStan enforce it in CI.
2. **Spec Kit baseline** — [`specs/001-baseline/spec.md`](../specs/001-baseline/spec.md) and the 100% code inventory
   [`specs/001-baseline/code-inventory.md`](../specs/001-baseline/code-inventory.md); the operator manual is
   [SPEC-KIT.md](SPEC-KIT.md).
3. **Repository REQs** — the nowo-tech bundle standards (Makefile, CI, docs, security) mapped to Makefile targets:
   `release-check` (REQ-MAKE-002), `check-no-cursor-coauthor` (REQ-GIT-001), `igor` (REQ-CS-008),
   `test-coverage` / `test-coverage-100` (REQ-TEST-003/006/008).

## User stories

- **US-01** — A package type-hints `CorrelationIdProviderInterface`, defaults to `NullCorrelationIdProvider`, and
  records the current id next to what it writes, without depending on Symfony.
- **US-02** — The host integration implements the provider once, so every package records the same id per request,
  message or command, and no id leaks between requests in a long-running worker.
- **US-03** — The host reads `X-Correlation-Id` or a W3C `traceparent` safely and carries the id across Messenger with
  `CorrelationIdStamp`.

## Validation

```bash
make release-check
git ls-files src | wc -l   # must equal the inventory count
```
