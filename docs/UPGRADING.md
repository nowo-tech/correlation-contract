# Upgrading

## Table of contents

- [Unreleased](#unreleased)
- [To 0.1.2](#to-012)
- [To 0.1.1](#to-011)
- [To 0.1.0](#to-010)

## Unreleased

## To 0.1.2

From **0.1.1**:

```bash
composer update nowo-tech/correlation-contract
```

From **0.1.1**: `composer update nowo-tech/correlation-contract`. No API change. Worth a look in your host application:

1. **Provider copied from `docs/USAGE.md`:** take the new example. `begin()` / `end()` became `beginMain()` /
   `beginNested()` and `end($unit)`. In a worker that keeps its kernel, the old example kept the id of a request that
   never ended.
2. **Public edge:** generate the id there, and accept an incoming `X-Correlation-Id` or `traceparent` only from a
   trusted proxy or service (see [SECURITY.md](SECURITY.md#trust-rules)).
3. **MySQL / MariaDB column:** ids are case-sensitive. Use `VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin`.

## To 0.1.1

From **0.1.0**:

```bash
composer update nowo-tech/correlation-contract
```

## To 0.1.0

First release. Install it with:

```bash
composer require nowo-tech/correlation-contract
```

Nothing to upgrade from: this is the first release line.

For packages adopting the contract:

1. Require `nowo-tech/correlation-contract` and accept an optional `CorrelationIdProviderInterface`, defaulting to
   `NullCorrelationIdProvider`.
2. Store `current()?->toString()` in a nullable column of up to 64 characters, compared case-sensitively, next to what
   you write.
3. Do not create, propagate or cache ids yourself: that is the host integration's job (see the README worker-mode
   rules).
