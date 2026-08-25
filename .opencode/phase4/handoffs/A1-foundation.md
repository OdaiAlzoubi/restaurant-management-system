# A1 Foundation — Result
## Status: DONE

## Files created: (paths)
- app/Domains/QRSession/Enums/QrSessionStatus.php (string-backed Active/Expired/Closed)
- app/Domains/QRSession/Enums/QrScanResultStatus.php (NotFound/Unavailable/SessionReady)
- app/Domains/QRSession/DTOs/QrScanResultDTO.php (readonly; static ctors notFound/unavailable/ready)
- app/Domains/QRSession/Exceptions/InvalidQrSessionException.php
- app/Domains/QRSession/Exceptions/QrSessionExpiredException.php
- app/Domains/QRSession/Exceptions/QrSessionClosedException.php
- app/Domains/QRSession/Models/QrSessionToken.php ($hidden token_hash, UPDATED_AT null, belongsTo QrSession via qr_session_id, method name `session()`)
- database/migrations/2026_08_22_100010_add_phase4_columns_to_qr_sessions_table.php
- database/migrations/2026_08_22_100020_create_qr_session_tokens_table.php (created_at only + legacy backfill INSERT...SELECT)

## Files modified: (paths)
- config/rms.php — flat `qr_session_ttl_minutes` → nested `qr_session.ttl_minutes` (180)
- app/Domains/QRSession/Models/QrSession.php — STATUS_* consts re-pointed at QrSessionStatus cases (BC names kept); enum cast on `status`; fillable per contract (`session_token` removed; added last_activity_at, restaurant_id, branch_id, closed_by_user_id); isActive() = Active identity && expires future (null-safe); relations tokens()/restaurant()/branch()/closedBy(); datetime cast for last_activity_at
- app/Domains/QRSession/Actions/StartQrSessionAction.php — config key migrated to `rms.qr_session.ttl_minutes`; stamps restaurant_id/branch_id from table; session_token hash persisted via forceFill()->save() post-create (see D14)
- app/Domains/QRSession/Actions/CloseQrSessionAction.php — stateMachine->transition() calls pass `->value` (shared machine is string-typed); fills keep enum consts (cast handles BackedEnum)
- app/Domains/Restaurant/Models/DiningTable.php — added activeSession(): HasOne where status=Active && expires_at>now(); nothing else changed
- tests/Feature/Domains/QrSession/QrSessionTest.php — 2 bare-string status assertions ('active'/'closed') → QrSessionStatus case identity; no behavioral assertions changed
- .opencode/phase4/02-DEVIATIONS.md — appended D14, D15

## Gates run: command -> result
- php artisan migrate:fresh --seed -> all migrations DONE incl. both new phase4 migrations, seeders OK
- php artisan test -> **517 passed / 1328 assertions** (baseline preserved, zero failures)

## Deviations added: (#refs into 02-DEVIATIONS.md)
- D14: session_token hash kept flowing after fillable removal (forceFill in StartQrSessionAction) so repo findActive(hash) + mint/reuse tests stay green until A2 rewires minting to qr_session_tokens.
- D15: backfill as portable query-builder join-update; columns nullable→backfill→NOT NULL via change() for safe live-DB migration.

## Notes for successor:
- `QrSession::STATUS_ACTIVE/EXPIRED/CLOSED` are now `QrSessionStatus` enum cases, NOT strings. Query-builder wheres with them bind fine (BackedEnum auto-value), and `$model->status === self::STATUS_*` identity works. But anything string-typed needs `->value` (see CloseQrSessionAction).
- A2: replace the forceFill block in StartQrSessionAction with qr_session_tokens writes (raw Str::random(64) → sha256 hex per contracts §Models); ValidateQrSessionAction should move to findActive-by-token-hash-in-tokens-table + throw InvalidQrSession/Expired/Closed exceptions (DTOs/exceptions already in place under Enums/, DTOs/, Exceptions/).
- `qr_session_tokens.backfill` only covers rows existing at migration time; sessions created by current minting get NO token row yet (A2 closes this gap) — race test expectation is "1 session + 2 tokens" post-A2.
- Migration A down() restores session_token NOT NULL+unique before dropping phase4 columns (strict reverse); it will fail if any NULL session_token exists — acceptable for dev rollback.
- PaymentTest's `$session->status)->toBe(QrSession::STATUS_CLOSED)` needed no edit (enum-case identity holds through the re-pointed const).
