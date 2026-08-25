# Phase 4 — A0 Auditor Report (2026-08-22)

## Verdict

**BASELINE NOT GREEN — pipeline BLOCKED pending orchestrator decision.**
The working tree is NOT the committed Phase-3 baseline: it already contains a
large body of uncommitted Phase-4 WIP (actions/enums/DTOs/policies/tests/migrations).
`php artisan test` = **554 tests: 550 passed, 3 failed, 1 error** (1,479 assertions).
All 4 failures are in *untracked* WIP test files, not in committed Phase 1–3 tests.

## Baseline checks

| Check | Result |
|---|---|
| `git status --short` | DIRTY — ~23 modified + ~30 untracked paths (full QRSession rework, new tests, 2 new migrations, views, lang) |
| `git log --oneline -5` | bb37a22 opencode (plan docs only); 1116003 A9 Phase-3 suite green (517); 94c79d0 A8; 140950c A7; 191ca6b A6 |
| `php artisan test` | 554 / 550 pass / 3 fail / 1 error |
| Failing | MiddlewareGateTest:80 closed-page copy mismatch; ScanFlowTest inactive-branch expects 404 got 302; ScanFlowTest `Cookie::getMaxLifetimeDelta()` undefined method (ERROR); StaffSessionScreenTest empty-state copy mismatch |
| `composer show simplesoftwareio/simple-qrcode` | **NOT INSTALLED** (absent from composer.json + lock). Actual package: `endroid/qr-code` 6.0.9 (+ bacon/bacon-qr-code ^3.0), used by app/Domains/Restaurant/Services/QrCodeGeneratorService.php |

## Fact verification

| # | Item | Verdict | Evidence |
|---|---|---|---|
| 1 | GET `/qr/{qr_token}` named `qr.scan`, `throttle:qr-scan` | CONFIRMED | routes/domains/qr.php:17-19; `session.expired` :21-22 (+ new admin staff session routes :28-36) |
| 2a | QrScanController | CONFIRMED (reworked) | app/Domains/QRSession/Http/Controllers/QrScanController.php — now delegates to QrSessionService::open, redirects to customer.menu with cookie |
| 2b | QrSessionService | CONFIRMED | app/Domains/QRSession/Services/QrSessionService.php |
| 2c | StartQrSessionAction | **MISMATCH — DELETED in tree** | git status `D`; replaced by ResolveOrCreateSessionAction.php |
| 2d | ValidateQrSessionAction | CONFIRMED (reworked) | execute(string $rawToken): typed exceptions, lazy-expire via CloseQrSessionAction::expire (ValidateQrSessionAction.php:24-51) |
| 2e | CloseQrSessionAction | CONFIRMED (reworked) | `close(QrSession $session, ?User $closedBy = null): QrSession` idempotent guard + dispatches QrSessionClosed; plus `expire(QrSession $session): QrSession` (CloseQrSessionAction.php:18,37) |
| 2f | QrSessionStateMachine | CONFIRMED | Support/QrSessionStateMachine.php:9-11 — active→[expired,closed] |
| 2g | Repository interface + Eloquent impl | CONFIRMED | Repositories/QrSessionRepositoryInterface.php, EloquentQrSessionRepository.php |
| 2h | EnsureValidQrSession middleware | CONFIRMED (already renders inline views) | Middleware/EnsureValidQrSession.php:28-48 → customer.session-expired / customer.session-closed; table-scoping check inline :39-49 |
| 2i | ExpireStaleQrSessionsJob | CONFIRMED | Jobs/ExpireStaleQrSessionsJob.php |
| 2j | QRSessionServiceProvider | CONFIRMED | Providers/QRSessionServiceProvider.php |
| 2k | QrSession model SESSION_COOKIE='rms_qr_session' | CONFIRMED | Models/QrSession.php:25 |
| 2l | STATUS_* string constants | **MISMATCH** | Now alias backed enum `QrSessionStatus` (Active/Expired/Closed) with enum cast on `status` (QrSession.php:19-23,80; Enums/QrSessionStatus.php) |
| 2m | fillable includes session_token | **MISMATCH** | session_token removed from fillable (QrSession.php:27-39); tokens moved to qr_session_tokens table (Models/QrSessionToken.php) |
| 3 | SHA-256 hashing at rest | CONFIRMED | ResolveOrCreateSessionAction.php:79 mintToken; ValidateQrSessionAction.php:30 findByTokenHash(hash('sha256', raw)); optional tableId check no longer inside validate — done by middleware vs route('table') |
| 4 | Scan flips dining_tables.status to 'occupied' | CONFIRMED | ResolveOrCreateSessionAction.php:41,68 (join path + create path), inside row-lock transaction :29-33 |
| 5 | Schedule ExpireStaleQrSessionsJob everyFiveMinutes + GenerateDailySalesSummaryJob daily | CONFIRMED | routes/console.php:13-14 (dailyAt('00:05')) |
| 6 | Flat config key `qr_session_ttl_minutes => 180` | **MISMATCH** | Nested block instead: config/rms.php:7-9 `'qr_session' => ['ttl_minutes' => 180]`; flat key has ZERO occurrences repo-wide |
| 7 | dining_tables.status enum available/occupied/reserved/inactive | CONFIRMED | database/migrations/2026_08_03_200020_create_dining_tables_table.php:19 |
| 8 | Existing QrSessionStateMachineTest + QrSessionTest exist and pass | CONFIRMED | Both present and among the 550 passing (failures were only in new WIP files); tree adds 9 more QRSession test files |
| 9 | menu.public route | CONFIRMED | routes/domains/menu.php:17 GET /menu/{branch} → PublicMenuController::show; also new customer.menu gated by qr.session (:19); PublicMenuQueryService::forBranch signature: `forBranch(Branch $branch, string $locale): Collection` (Services/PublicMenuQueryService.php:26) |
| 10 | bootstrap/app.php 'qr.session' alias | CONFIRMED | bootstrap/app.php:29 |
| 11 | TablePolicy two-tier scope | CONFIRMED | Restaurant/Policies/TablePolicy.php — see summary below |
| 12 | simplesoftwareio/simple-qrcode present | **MISMATCH** | endroid/qr-code 6.0.9 installed instead (see baseline table) |

### TablePolicy scope shape (<=6 lines)
viewAny = `view-tables` permission only (list across allowed scope).
view/update = permission (`view-tables` / `manage-tables`) AND actor.restaurant_id == table's branch restaurant AND branch scope.
Branch scope: actor.branch_id null (HQ) sees all branches; otherwise must equal table.branch_id.
updateStatus/delete delegate to update; regenerate uses dedicated `regenerate-table-qr` permission with identical two-tier scoping.

## Config-key consumers (`rms.qr_session.ttl_minutes`)
- app/Domains/QRSession/Actions/ResolveOrCreateSessionAction.php:65 — sole consumer
- Flat key `qr_session_ttl_minutes`: no definition, no consumers anywhere.

## Blocker options for orchestrator
(a) stash/commit WIP and re-baseline the clean Phase-3 tree (expect 517 green), or
(b) accept the dirty tree as de-facto baseline; fix the 4 red WIP tests first (A6 scope),
then let A1 proceed. No application code was touched by A0.
