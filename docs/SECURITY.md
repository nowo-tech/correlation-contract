# Security

Security posture of `nowo-tech/correlation-contract`.

## Table of contents

- [Scope](#scope)
- [Reporting a vulnerability](#reporting-a-vulnerability)
- [Attack surface](#attack-surface)
- [Trust rules](#trust-rules)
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
`unserialize()` applies the same check as the constructor; still, never unserialize data from an untrusted source.

The format makes an id safe in a header and in a log line, not everywhere: `.`, `..`, `-rf` and `123` are valid. Never
use an id as a file name, a URL path segment, a command argument or an array key.

`generate()` uses `random_bytes()` (CSPRNG). Correlation ids are **identifiers, not secrets**: never use one as an
authorisation token or a capability.

## Trust rules

The value object checks the format; it cannot know who sent the id. A client that has seen an id (in a response, a log
excerpt, a support ticket) can send it again with its own requests, also from another tenant. A host that takes every
well-formed `X-Correlation-Id` lets its clients mix their records into someone else's search or audit trail.

1. **On a public edge, generate the id.** Accept an incoming one only from a trusted proxy or service. If the id a
   client sent is useful, store it separately, never as the correlation id. The same goes for `traceparent`.
2. **Never treat an id as unique or as proof** of who did something, or that two records belong together.
3. **Always filter by tenant first**, then by id. A screen that filters by id alone can show rows of several tenants.
4. **Do not send the id to third parties** unless you want them to have it: it links your requests for whoever receives
   it.

## Information disclosure

The exception message of `fromString()` states the length of the rejected value, never the value, so an invalid id
cannot be reflected into logs or responses through the message.

## Dependencies and update policy

`require` is `php: >=8.2 <8.7` and nothing else. `symfony/messenger` is in `suggest` (and `require-dev` for the
tests); `conflict: symfony/messenger <7.4`. Development tooling does not ship: `.gitattributes` marks the tests, the
specs, the scripts, the CI, editor and agent files and the tooling configs `export-ignore`, so the zip that GitHub
builds and Packagist serves holds only `src/`, `docs/` (without images), `composer.json`, `README.md`,
`CODE_OF_CONDUCT.md` and `LICENSE`. Up to 0.1.1 that list was incomplete. Check it with
`git archive HEAD | tar -t`.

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
| REQ-SEC-004 AI audit recorded | ✅ Audited 2026-12-30 (0.1.1): no medium or high finding open |
