# RMS Deviation Registry (snapshot for A0 at Phase 0)

Live registry lives at `.opencode/progress/DEVIATIONS.md` — append there, then refresh this snapshot.

`D<n>: <phase> — <what deviated> | <reason> | <impact>`

- D1: project | Laravel 13.23 used instead of plan's Laravel 12 | composer.json ^13.8, all plan features supported | user-approved; agents target Laravel 13 APIs
- D2: project | Pest was not installed in the skeleton; PHPUnit 12 present | plan §9 mandates Pest | A0 installs Pest (composer require pestphp/pest --dev + pest:install)
- D3: environment | `npm` blocked by PowerShell execution policy | security default | always use `npm.cmd` for all npm operations
- D4: environment | PHP 8.3.30 had gd/imagick disabled | simple-qrcode + intervention/image require it | orchestrator enabled `extension=gd` in php.ini (validated: extension_loaded('gd') === true)
- D5: testing | plan §9.1: SQLite unit / MySQL feature | phpunit.xml default is sqlite :memory: for the whole suite | A0 sets DB to MySQL `rms_test` for the suite; unit tests keep repositories mocked (no DB) per §9.2, so parity concerns are nil
- D6: phase 0 | simple-qrcode (simplesoftwareio) could not install: requires bacon/bacon-qr-code ^2.0 which conflicts with laravel/fortify v1.37.3's bacon/bacon-qr-code ^3.0 (2FA) | version conflict, `--with-all-dependencies` also blocked | fell back to `endroid/qr-code ^6.0` (resolved 6.0.9 for PHP 8.3); A2's QrCodeGeneratorService should target the endroid API
- D7: phase 0 | none — Pest installed and initialized successfully (tests/Pest.php created); PHPUnit kept as runner underneath | n/a | no deviation recorded
- D8: phase 4 | plan doc assumed `/t/{qrToken}` (`qr.resolve`, `throttle:qr-resolve`) and a Restaurant-domain `QrResolutionController` | actual shipped Phase-2 surface is `/qr/{qr_token}` (`qr.scan`, `throttle:qr-scan`) handled by `Domains/QrSession/Http/Controllers/QrScanController` | kept the shipped route/controller; printed QR URLs unchanged
- D9: phase 4 | plan doc wanted new `customer_sessions` + `customer_session_tokens` tables | `qr_sessions` existed since Phase 0 | evolved additively (`restaurant_id`, `branch_id`, `last_activity_at`, `closed_by_user_id`) + new `qr_session_tokens`; token table named `qr_session_tokens`
- D10: phase 4 | plan doc §12 rejected stored occupancy | scan flips `dining_tables.status` to `occupied` (shipped, tested behavior) | retained the flip; occupancy additionally derivable via `DiningTable::activeSession()`
- D11: phase 4 | session status typing: doc wanted a fresh backed enum only | shipped string constants + `QrSessionStateMachine` + tests compare strings | introduced `QrSessionStatus` backed enum WITH model cast; constants kept as aliases so existing comparisons hold
- D12: phase 4 | cleanup as Artisan command per doc §15.5/§25 | scheduled `ExpireStaleQrSessionsJob` already ran every 5 min | job retained; also releases table back to `available` when no active orders exist
- D13: phase 4 | middleware failure UX: doc wanted inline renders | shipped middleware redirected to `session.expired` | now renders `customer.session-expired` / `customer.session-closed` inline (200), distinct pages, both localized
- D14: phase 4 | hashed session tokens listed as new work in doc §9.4 | already implemented + tested since the earlier scaffold | marked pre-satisfied; tokens now live per-device in `qr_session_tokens` (SHA-256), enabling multi-device join onto one shared session
- D15: phase 4 | race-proof test needs real cross-connection row locks on MySQL | RefreshDatabase wraps tests in uncommitted transactions, blocking guard locks on fixture rows | dedicated test runs without traits: idempotent `migrate` in beforeEach, autocommitted fixtures, explicit afterEach teardown; proves resolver blocks on `lockForUpdate` (1205) then proceeds
