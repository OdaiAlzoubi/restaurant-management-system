# Phase 4 — Deviations Ledger

Columns: # | Topic | Plan-doc assumption | Actual codebase | Disposition

| # | Topic | Plan-doc assumption | Actual codebase | Disposition |
|---|---|---|---|---|
| 1 | Route | `/t/{qrToken}` named `qr.resolve`, throttle `qr-resolve` | `/qr/{qr_token}` named `qr.scan`, throttle `qr-scan` (routes/domains/qr.php:17-19) | keep actual |
| 2 | Tables | new `customer_sessions` + `customer_session_tokens` | `qr_sessions` exists since Phase-0 (evolved in WIP by uncommitted migrations 2026_08_22_100010/100020) | evolve additively + new `qr_session_tokens` |
| 3 | Token table name | `customer_session_tokens` | `qr_session_tokens` (Models/QrSessionToken.php; migration 2026_08_22_100020) | use `qr_session_tokens` |
| 4 | Occupancy | doc rejects stored occupancy | scan flips dining_tables.status to 'occupied' inside row-lock txn (ResolveOrCreateSessionAction.php:41,68), tested | keep flip |
| 5 | Repository/state machine | doc says build neither | both exist w/ tests (Repositories/*, Support/QrSessionStateMachine.php, QrSessionStateMachineTest passes) | retain where useful |
| 6 | Cleanup | Artisan command | scheduled ExpireStaleQrSessionsJob everyFiveMinutes (routes/console.php:13) | keep job |
| 7 | Session status typing | backed enum CustomerSessionStatus | A0 verified: tree NOW has backed enum QrSessionStatus + enum cast + STATUS_* aliases (QrSession.php:19-23,80) — seeded disposition "keep constants" is superseded by the WIP already in tree | accept shipped enum cast; do not reintroduce plain strings |
| 8 | Hashed tokens | hashing listed as new work | already implemented+tested (ResolveOrCreateSessionAction.php:79 mint; ValidateQrSessionAction.php:30 lookup; QrSessionToken.token_hash hidden) | pre-satisfied |
| 9 | Middleware failure UX | current redirects to session.expired | A0 verified: middleware ALREADY renders distinct inline views customer.session-expired / customer.session-closed (EnsureValidQrSession.php:28-48); legacy session.expired route still exists | intentional change appears already made in tree — A3 must reconcile tests/copy, not implement from scratch |
| 10 | Controller naming | QrResolutionController in Restaurant domain | QrScanController in QRSession domain (+ HandleQrScanAction, StaffQrSessionController, CustomerMenuController) | adapt names throughout |

## Auditor additions (out-of-scope discovery, rule 4)

| # | Topic | Plan-doc assumption | Actual codebase | Disposition |
|---|---|---|---|---|
| 11 | QR package | simplesoftwareio/simple-qrcode present | absent from composer.json/lock/vendor; endroid/qr-code 6.0.9 + bacon/bacon-qr-code ^3.0 power QrCodeGeneratorService | keep endroid; never reference simplesoftwareio |
| 12 | Config shape | flat `qr_session_ttl_minutes => 180` | nested `rms.qr_session.ttl_minutes = 180` (config/rms.php:7-9), single consumer ResolveOrCreateSessionAction.php:65; flat key has zero occurrences | keep nested block |
| 13 | Start action | StartQrSessionAction persists raw token on qr_sessions | deleted in tree; replaced by row-lock ResolveOrCreateSessionAction + per-device QrSessionToken rows | keep replacement (matches A2 scope) |
| 14 | Validate tableId check | optional tableId arg on validate | validate() takes only rawToken; table-scoping moved to middleware vs route('table') (EnsureValidQrSession.php:39-49) | keep middleware scoping |
| 15 | Model fillable | QrSession.fillable includes session_token | session_token dropped from fillable; retirement migration for the column pending A3 cleanup | confirm drop lands with cleanup migration |
| 16 | Baseline | Phase-3 committed baseline green before Phase 4 starts | tree dirty with WIP; suite red: 554/550 pass/3 fail/1 error — all failures in untracked WIP test files | BLOCKED until orchestrator picks stash-vs-accept (see 01-AUDIT.md) |
