# A5 Ops & Events — Result
## Status: DONE

## Files created: (paths)
- app/Domains/QrSession/Listeners/LogQrSessionActivity.php — single `handle(QrSessionClosed $event): void`; one structured `Log::info('qr_session.closed', [...])` line on the default (standard) channel with ONLY: qr_session_id, dining_table_id, branch_id (session column), restaurant_id, closed_by_user_id (nullable, from event), timestamp (`now()->toISOString()`). Message string mirrors the `table.qr_regenerated` / `payment.completed` dot-action naming used by sibling audit listeners. No token/hash fields anywhere.

## Files modified: (paths)
- app/Domains/QrSession/Providers/QRSessionServiceProvider.php — `Event::listen(QrSessionClosed::class, LogQrSessionActivity::class)` added in boot(), mirroring RestaurantServiceProvider/AuthServiceProvider convention (no #[AsEventListener] usage exists in this codebase).
- app/Domains/QrSession/Http/Controllers/StaffQrSessionController.php — D24 fixed: both close() flash strings now use `__('tables.session_close_none', ...)` / `__('tables.session_closed', ...)` instead of inline English.
- lang/en/tables.php — added `session_close_none`, `session_closed`.
- lang/ar/tables.php — added the same keys with Arabic translations.

## Gates run: command -> result
- vendor/bin/pint on all touched files -> passed
- php artisan test -> **517 passed / 1338 assertions** (zero failures)
- php artisan migrate:fresh --seed -> all migrations + RolePermissionSeeder/DemoRestaurantSeeder OK

## Deviations added: (#refs into 02-DEVIATIONS.md)
- None new. D24 marked RESOLVED in 02-DEVIATIONS.md.

## Notes for successor:
- ExpireStaleQrSessionsJob verified aligned — NO changes needed: uses repo `expiredActiveSessions()` (enum-cast STATUS_ACTIVE + expires_at<=now) → `CloseQrSessionAction::expire()`; never reads/writes deprecated `session_token`; flips table back via `$table->update(['status' => 'available'])`. The bare `'available'` string is the codebase-wide convention for dining_tables.status (no TableStatus enum exists — DiningTable scope, CreateTableAction, CloseQrSessionOnPayment all do the same); left as-is deliberately.
- Token-safety sweep result: raw token appears ONLY in minting internals (ResolveOrCreateSessionAction::mintToken), validation hash lookup (ValidateQrSessionAction), cookie creation (QrScanController::makeSessionCookie), QrScanResultDTO carry, and QrSessionService::open() return pair. No Log()/echo/dump of tokens or hashes in any QrSession path. Note: Restaurant domain's LogTableQrAuditListener logs `previous_token_hash` — that is the TABLE QR credential audit (Phase 2 behavior, DO-NOT-TOUCH scope), not a qr_sessions session token; untouched.
- Listener intentionally does NOT use AuditLogService: brief requires one structured line on the standard log channel with a fixed field set; AuditLogService writes DB rows + ip/user_agent (different surface, different fields).
