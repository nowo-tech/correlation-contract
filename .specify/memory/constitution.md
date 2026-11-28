# Constitution — Nowo CorrelationContract

## Purpose

Framework-free correlation id contract for nowo-tech bundles and DDD modules: the `CorrelationId` value object,
`CorrelationIdProviderInterface` (implemented by the host's integration), `NullCorrelationIdProvider` (the default of
consuming packages), `CorrelationContext`, `Headers` and an optional Messenger stamp. Namespace
`Nowo\CorrelationContract\`.

## Non-negotiables

1. No runtime dependency beyond PHP (no Symfony or PSR packages in `require`); only `src/Messenger/` names
   `symfony/messenger`, which stays in `suggest` and `require-dev`.
2. The public surface is frozen within a major (from 1.0): adding an interface method, changing the id format or a
   header name is a major change.
3. No mutable state (FrankenPHP worker mode, kernel reset false); PHPStan FrankenPHP rulesets and Igor stay clean.
   The provider docblock carries the per-request reset rules for implementations.
4. PHPStan level 8 with empty `ignoreErrors`; line and method coverage of `src/` = 100%.
5. REQ-GIT-001: no AI co-author trailers in commits.
6. Provider implementations live in the host's integration, never here.
