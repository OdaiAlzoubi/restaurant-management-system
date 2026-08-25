# Orchestrator — Handoff (final)

Status: DONE
Files created: tests/Unit/Domains/QrSession/ResolveOrCreateSessionRaceTest.php, .opencode/phase4/* protocol files
Files modified: app/Domains/QRSession/Actions/HandleQrScanAction.php, app/Domains/QRSession/Http/Controllers/QrScanController.php, database/migrations/2026_08_22_100010_add_phase4_columns_to_qr_sessions_table.php, tests/Feature/Domains/QrSession/{MiddlewareGateTest,StaffSessionScreenTest,ScanFlowTest}.php, README.md, docs/schema.md, docs/routes.md, docs/deviations.md; deleted app/Domains/QRSession/Services/QrSessionService.php
Tests: php artisan test → 555 passed / 0 failed / 1483 assertions; pint --test clean; npm run build ok
Deviations added: D8–D15 in docs/deviations.md
Contracts: HandleQrScanAction::execute(string $qrToken, ?string $clientToken = null, ?Request $request = null): QrScanResultDTO is the single scan entry point; reuse path returns the SAME raw token (no new token row) when the cookie still validates for this table.
Notes for successor: nothing outstanding. Race test intentionally avoids RefreshDatabase (uses idempotent `migrate` + explicit teardown) because a wrapping transaction blocks cross-connection lock acquisition; do not add traits to that file.
