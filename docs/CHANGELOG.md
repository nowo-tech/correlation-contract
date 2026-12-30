# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[0.1.2] - 2026-12-30](#012---2026-12-30)
- [[0.1.1] - 2026-12-30](#011---2026-12-30)
- [[0.1.0] - 2026-11-28](#010---2026-11-28)

## [Unreleased]

## [0.1.2] - 2026-12-30

### Fixed

- The package archive holds only what a host needs (`src/`, `docs/`, `composer.json`, `README.md`, `LICENSE`,
  `CODE_OF_CONDUCT.md`): the `.gitattributes` list is complete. `docs/SECURITY.md` and `docs/CONTRIBUTING.md`, which
  the README links to, now ship.
- `CorrelationId` checks the format on `unserialize()` as well and throws `InvalidArgumentException` for anything else.
  The serialized form is unchanged.

### Documentation

- `docs/USAGE.md`: a new example provider. A main request drops what an earlier one left behind, ending a unit twice is
  harmless, the depth is limited; the package's tests run it. It also says where to begin and end each unit of work.
- README and `docs/SECURITY.md`: trust rules for incoming ids (generate on a public edge, never unique and never proof,
  filter by tenant first, not to third parties).
- An id is not a safe file name, path segment, command argument or array key; the column that stores it needs a
  case-sensitive (ASCII binary) collation.

## [0.1.1] - 2026-12-30

### Changed

- PHP 8.6 support in CI (stable, no allowed failures): `composer.json` allows PHP below 8.7 (was below 8.6) and `.github/workflows/forward-compat.yml` runs a PHP 8.6 cell.

## [0.1.0] - 2026-11-28

### Added

- **`CorrelationId`**: immutable value object, 1 to 64 characters out of `[A-Za-z0-9._:-]` (a W3C trace id, a UUID
  or a ULID fits); `fromString()` (throws `InvalidArgumentException` without echoing the input), `tryFromString()`
  (null for null or invalid input), `generate()` (32 lowercase hex from `random_bytes()`), `tryFromTraceparent()`
  (the trace-id of a valid W3C traceparent, else null), `toString()` / `__toString()` and `equals()`.
- **`CorrelationIdProviderInterface`**: `current(): ?CorrelationId` and `currentOrGenerate(): CorrelationId`, with
  the worker-mode rules for implementations (set and clear per request, message or command, restore the outer id
  after a nested one, never store an id generated outside a unit of work).
- **`NullCorrelationIdProvider`**: the stateless default of consuming packages (never a current id, a new id on
  every `currentOrGenerate()`).
- **`CorrelationContext`**: a correlation id plus an optional `causedBy`, with `withCausedBy()`.
- **`Headers`**: `CORRELATION_ID = 'X-Correlation-Id'` and `TRACEPARENT = 'traceparent'`.
- **`Messenger\CorrelationIdStamp`** (optional, needs `symfony/messenger`, which is only in `suggest` and
  `require-dev`): carries a correlation id and an optional cause; `fromContext()` / `toContext()`.

### Documentation

- README (roles, format, headers and traceparent mapping, worker-mode rules, causation, stamp, consumer example),
  docs base set, Spec Kit baseline `specs/001-baseline` (6/6 files), org scaffold (CI, PR lint, release, Dependabot,
  co-author checks, Makefile and Docker dev container).
