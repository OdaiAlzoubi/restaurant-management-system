# A0 Auditor — Handoff
Status: BLOCKED (baseline suite red: 3 failed + 1 error, all in untracked WIP test files; working tree is not the committed Phase-3 baseline)
Files created: .opencode/phase4/01-AUDIT.md, .opencode/phase4/02-DEVIATIONS.md, .opencode/phase4/handoffs/A0-auditor.md
Files modified: none (application code untouched; only 00-ORCHESTRATION.md Task Board row)
Tests: php artisan test → 554 tests, 550 passed, 3 failed, 1 error (1,479 assertions)
Deviations added: rows 11–16 in 02-DEVIATIONS.md (endroid vs simplesoftwareio; nested config key; StartQrSessionAction deleted; tableId check moved to middleware; fillable drop; red-baseline blocker)
Contracts added/changed: none

## Baseline counts
- Suite: 554 / 550 pass / 3 fail / 1 error.
- Failures (all untracked WIP files): MiddlewareGateTest closed-page copy mismatch;
  ScanFlowTest inactive-branch expects 404 got 302; ScanFlowTest cookie-flag test
  errors on `Cookie::getMaxLifetimeDelta()` (undefined); StaffSessionScreenTest
  empty-state copy mismatch.
- Committed Phase-3 reference point: 1116003 "A9: Phase 3 test suite green (517)".

## Git state
DIRTY. ~23 modified + ~30 untracked paths: full QRSession rework (enums, DTOs,
exceptions, policies, events, listeners, QrSessionToken model), 2 new migrations
(2026_08_22_100010_add_phase4_columns_to_qr_sessions_table,
2026_08_22_100020_create_qr_session_tokens_table), new controllers/routes/views/
lang/tests. Last commit bb37a22 adds plan docs only.

## MISMATCH findings (vs audit checklist)
1. simplesoftwareio/simple-qrcode NOT installed → endroid/qr-code 6.0.9 (+ bacon/bacon-qr-code ^3.0).
2. StartQrSessionAction deleted in tree → ResolveOrCreateSessionAction (row-lock join-or-create).
3. STATUS_* are aliases of backed enum QrSessionStatus with enum cast (no plain strings).
4. QrSession.fillable no longer contains session_token (tokens moved to qr_session_tokens).
5. Flat config key `qr_session_ttl_minutes` absent → nested `rms.qr_session.ttl_minutes = 180`.
6. ValidateQrSessionAction::execute(string $rawToken) has NO tableId arg — scoping done by middleware vs route('table').
7. EnsureValidQrSession already renders inline customer.session-expired/session-closed views (deviation #9's planned change is already present).
Confirmed: qr.scan route+throttle+session.expired; state machine active→expired/closed; repo pair; occupied flip (:41,:68); schedules console.php:13-14; dining_tables status enum (migration line 19); menu.public GET /menu/{branch}; bootstrap/app.php:29 alias; TablePolicy two-tier scope; both legacy QR tests exist and pass within the 550.

## qr_session_ttl_minutes consumers (grep result)
Flat key `qr_session_ttl_minutes`: ZERO occurrences repo-wide (not defined, not read).
Nested key `rms.qr_session.ttl_minutes`: ONE consumer —
app/Domains/QRSession/Actions/ResolveOrCreateSessionAction.php:65 (`config('rms.qr_session.ttl_minutes', 180)`).

## CloseQrSessionAction actual signature
- close(QrSession $session, ?User $closedBy = null): QrSession — idempotent (returns early unless STATUS_ACTIVE), dispatches QrSessionClosed event.
- expire(QrSession $session): QrSession — flips ACTIVE→EXPIRED via state machine.
File: app/Domains/QRSession/Actions/CloseQrSessionAction.php:18,37.

## PublicMenuQueryService::forBranch exact signature
public function forBranch(Branch $branch, string $locale): Illuminate\Support\Collection
File: app/Domains/Menu/Services/PublicMenuQueryService.php:26.

## Notes for successor (A1)
- Do NOT start until orchestrator resolves the blocker: either stash/commit WIP and
  re-baseline clean tree (expect 517 green), or accept dirty tree as de-facto baseline
  and have A6 fix the 4 red WIP tests first.
- Plan doc's assumptions about package/config/status-typing/controller names are stale
  vs tree — follow 02-DEVIATIONS.md dispositions, especially rows 7, 9, 11–14.
- Two uncommitted Phase-4 migrations already exist; coordinate numbering/content with
  A1 rather than duplicating.
- Read-only mandate respected: no app/config/route/test changes, no migrations run.
