# Security

Security posture of `nowo-tech/correlation-contract`.

## Table of contents

- [Scope](#scope)
- [Reporting a vulnerability](#reporting-a-vulnerability)
- [Attack surface](#attack-surface)
- [Information disclosure](#information-disclosure)
- [Dependencies and update policy](#dependencies-and-update-policy)
- [Release security checklist (12.4.1)](#release-security-checklist-1241)

## Scope

A value object, an interface, a null implementation, a context value object, header names and an optional Messenger
stamp. No services, no I/O, no database, file or network access, no configuration and no runtime dependency beyond
PHP.

## Reporting a vulnerability

Report privately to <hectorfranco@nowo.tech>. Do not open a public issue for an unfixed vulnerability.

## Attack surface

Correlation ids usually come from request headers, so they are untrusted input. `CorrelationId` accepts only 1 to 64
characters out of `[A-Za-z0-9._:-]` (anchored, `D` modifier: no trailing newline), which rules out header injection
(CR/LF), log forging, markup and oversize values. `tryFromString()` and `tryFromTraceparent()` return null instead of
throwing, so an edge falls back to a generated id. Both patterns are linear (no backtracking blow-up).

`generate()` uses `random_bytes()` (CSPRNG). Correlation ids are **identifiers, not secrets**: never use one as an
authorisation token or a capability.

## Information disclosure

The exception message of `fromString()` states the length of the rejected value, never the value, so an invalid id
cannot be reflected into logs or responses through the message.

## Dependencies and update policy

`require` is `php: >=8.2 <8.7` and nothing else. `symfony/messenger` is in `suggest` (and `require-dev` for the
tests); `conflict: symfony/messenger <7.4`. Development tooling never ships: the archive excludes `tests/`,
`.github/` and the tooling configs.

## Release security checklist (12.4.1)

| Item | Status (0.1.x) |
| --- | --- |
| `docs/SECURITY.md` and `.github/SECURITY.md` present | ✅ |
| `.env` files ignored; no secrets in the repository | ✅ |
| Safe defaults | ✅ (no configuration, no I/O; the null provider stores nothing) |
| Input validation | ✅ (id format; traceparent parsing per W3C) |
| `composer audit` clean | ✅ (CI) |
| No secrets / personal data in logs | ✅ (no logging; rejected values are not echoed) |
| Cryptography, permissions, limits | ✅ (`random_bytes()` for generated ids; 64-character limit) |
| REQ-SEC-004 AI audit recorded | ⏳ Pending: no audit result is recorded for 0.1.x yet |
