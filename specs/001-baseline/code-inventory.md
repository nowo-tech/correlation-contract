# Code inventory — 100% traceability

**Baseline spec**: [`spec.md`](spec.md)
**Package**: `nowo-tech/correlation-contract`
**Last audited**: 2026-11-28 (`git ls-files src | wc -l` → 6)

## Contract (`src/`)

| Source file | Spec section | Requirement IDs | Status |
| --- | --- | --- | --- |
| `CorrelationId.php` | Requirements | FR-ID-001, FR-ID-002, FR-ID-003, FR-WORKER-001 | Mapped |
| `CorrelationIdProviderInterface.php` | Requirements | FR-PROV-001 | Mapped |
| `NullCorrelationIdProvider.php` | Requirements | FR-PROV-002, FR-WORKER-001 | Mapped |
| `CorrelationContext.php` | Requirements | FR-CTX-001 | Mapped |
| `Headers.php` | Requirements | FR-HDR-001 | Mapped |
| `Messenger/CorrelationIdStamp.php` | Requirements | FR-MSG-001 | Mapped |

## Coverage summary

| Category | Files | Mapped |
| --- | ---: | ---: |
| Contract | 6 | 6 |
| **Total production sources** | **6** | **6** |
