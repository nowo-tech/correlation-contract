# Feature Specification: CorrelationContract baseline (100% code coverage)

**Feature Branch**: `feat/0.1.0-initial`
**Created**: 2026-11-28
**Status**: Implemented (0.1.0 release candidate)
**Code inventory**: [`code-inventory.md`](code-inventory.md)  
**Integrator specification**: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md) (integrator docs: [installation](../../docs/INSTALLATION.md), [configuration](../../docs/CONFIGURATION.md), [usage](../../docs/USAGE.md))  
**Input**: Owner request: one correlation id per request, message or command, shared by several nowo-tech bundles
(audit, HTTP log, task board) and implemented by the host's integration.

## Summary

`nowo-tech/correlation-contract` defines the correlation id format, the provider port the host implements, a null
default for consuming packages, a causation value object, header names and an optional Messenger stamp. It depends
on nothing but PHP.

## User Scenarios & Testing

### User Story 1 — Record the current id from a package (Priority: P1)

**Acceptance**: **Given** a package that accepts `CorrelationIdProviderInterface` with the `NullCorrelationIdProvider`
default, **When** no host provider is bound, **Then** `current()` is null and nothing is recorded; **When** the host
binds a provider, **Then** the package records the host's id.

### User Story 2 — Parse incoming ids safely (Priority: P1)

**Acceptance**: **Given** an `X-Correlation-Id` value with CR/LF, spaces or more than 64 characters, **Then**
`tryFromString()` returns null and `fromString()` throws without echoing it; **Given** a valid traceparent, **Then**
`tryFromTraceparent()` returns its trace-id.

### User Story 3 — Carry the id across Messenger (Priority: P2)

**Acceptance**: **Given** an envelope with a `CorrelationIdStamp` (id + causedBy), **When** it goes through
Messenger's PHP serializer, **Then** the decoded stamp holds the same values.

## Requirements

- **FR-ID-001**: `CorrelationId` accepts 1–64 characters out of `[A-Za-z0-9._:-]`; `fromString()` throws
  `InvalidArgumentException`, `tryFromString()` returns null; `toString()`, `__toString()`, `equals()` (exact).
  `unserialize()` applies the same check.
- **FR-ID-002**: `generate()` returns 32 lowercase hex characters from `random_bytes(16)`.
- **FR-ID-003**: `tryFromTraceparent()` returns the trace-id of a valid W3C traceparent (rejects version `ff`, extra
  fields on version 00, all-zero ids, uppercase), else null.
- **FR-PROV-001**: `CorrelationIdProviderInterface` has `current(): ?CorrelationId` and
  `currentOrGenerate(): CorrelationId`; its docblock states the worker-mode reset rules.
- **FR-PROV-002**: `NullCorrelationIdProvider` returns null from `current()` and a new id from every
  `currentOrGenerate()`, storing nothing.
- **FR-CTX-001**: `CorrelationContext(correlationId, ?causedBy)` with `withCausedBy()`.
- **FR-HDR-001**: `Headers::CORRELATION_ID = 'X-Correlation-Id'`, `Headers::TRACEPARENT = 'traceparent'`.
- **FR-MSG-001**: `Messenger\CorrelationIdStamp implements StampInterface` with `correlationId`, `causedBy`,
  `fromContext()`, `toContext()`; `symfony/messenger` only in `suggest` / `require-dev`.
- **FR-FREE-001**: No file outside `src/Messenger/` imports anything but PHP and this package (tested).
- **FR-WORKER-001**: No mutable state: PHPStan FrankenPHP classic + worker rulesets and Igor are clean.

## Key entities

- **`CorrelationId`**: the validated id.
- **`CorrelationContext`**: the id with an optional causation id.
- **`Messenger\CorrelationIdStamp`**: the same pair carried on a Messenger envelope.

## Assumptions

- The host application binds its own provider and resets it between requests, messages and commands.
- `symfony/messenger` is installed only when the stamp is used.

## Success Criteria

- **SC-001**: **6/6** files under `src/` mapped in [`code-inventory.md`](code-inventory.md).
- **SC-002**: Line and method coverage of `src/` = 100% (CI gate).
- **SC-003**: No `require` entry besides `php`.

## Non-goals

- Provider implementations, HTTP listeners, Messenger middleware (host integration).
- Full OpenTelemetry propagation (span ids, tracestate).

## Validation

```bash
make release-check
git ls-files src | wc -l   # 6
```
