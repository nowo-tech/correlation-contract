# Upgrading

## Table of contents

- [Unreleased](#unreleased)

## Unreleased

Nothing to upgrade from: this is the first release line.

For packages adopting the contract:

1. Require `nowo-tech/correlation-contract` and accept an optional `CorrelationIdProviderInterface`, defaulting to
   `NullCorrelationIdProvider`.
2. Store `current()?->toString()` in a nullable column of up to 64 characters next to what you write.
3. Do not create, propagate or cache ids yourself: that is the host integration's job (see the README worker-mode
   rules).
