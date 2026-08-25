# A3 HTTP Surface — Result
## Status: DONE

## Files created: (paths)
- app/Domains/QRSession/Policies/QrSessionPolicy.php
- app/Domains/QRSession/Http/Controllers/StaffQrSessionController.php
- app/Domains/QRSession/Http/Controllers/CustomerMenuController.php
- resources/views/customer/session-expired.blade.php (extends layouts.app, Bootstrap 5, bi icons)
- resources/views/customer/session-closed.blade.php
- lang/en/customer.php + lang/ar/customer.php (back_home / expired.* / closed.* keys)

## Files modified: (paths)
- app/Domains/QRSession/Http/Middleware/EnsureValidQrSession.php — REWRITTEN per contracts: cookie missing/empty → render `customer.session-expired` (200); `ValidateQrSessionAction::execute()` in try/catch → Invalid|Expired → `customer.session-expired`, Closed → `customer.session-closed`; route('table') cross-check kept (mismatch → session-expired render); on success populates QrSessionContext::set() + throttled `last_activity_at` write (only when null or older than 5 min). Redirect::route('session.expired') removed.
- app/Domains/QRSession/Actions/ValidateQrSessionAction.php — legacy `validate()` BC shim DELETED; only `execute()` remains (D17 closed).
- app/Domains/Orders/Http/Controllers/CustomerOrderController.php — `sessionFromCookie()` migrated to `execute()` catching Invalid|Expired|Closed → null (exact shim behavior preserved); `sessionExpired()` fallback untouched.
- app/Domains/QRSession/Providers/QRSessionServiceProvider.php — `Gate::policy(QrSession::class, QrSessionPolicy::class)` in boot (D21).
- app/Domains/QRSession/Http/Controllers/QrScanController.php — redirect target `menu.public` → `customer.menu` per contracts §HTTP surface (D20); still uses QrSessionService::open(); cookie params unchanged (rms_qr_session, 43200 min, httpOnly, lax, secure=prod).
- routes/domains/menu.php — GET `/customer/menu` name `customer.menu` middleware `qr.session` inside the web group (no extra rate limiter); menu.public route untouched.
- routes/domains/qr.php — added localized admin group (mirrors restaurant.php stack: auth, ensure.user.is.active, ensure.password.changed, localizationRedirect, localeSessionRedirect; prefix admin; name prefix admin.) with tables.session.show/close; scan + session-expired definitions untouched (D13 updated).
- tests/Feature/Domains/QrSession/QrSessionTest.php — scan redirect asserts → customer.menu (helper + mint/reuse/rescan-after-close); 4 rejection tests now assert inline 200 view renders (expired test additionally asserts lazy-expire to Expired status); imports swapped (View for RedirectResponse).
- tests/Feature/Domains/Orders/CustomerOrderTest.php — "rejects an order without a valid QR session" asserts inline 200 render of customer.session-expired (orders.store sits behind qr.session alias) (D23).
- tests/Feature/Domains/Restaurant/RestaurantTest.php — regenerate test's scan assert → customer.menu.

## Gates run: command -> result
- php artisan migrate:fresh --seed -> all migrations + seeders OK
- php artisan test -> **517 passed / 1338 assertions** (baseline count preserved; +10 assertions from tightened rejection tests)
- vendor/bin/pint on all touched files -> clean
- Policy discovery: Gate::getPolicyFor(QrSession::class) resolves App\Domains\QrSession\Policies\QrSessionPolicy

## Deviations added: (#refs into 02-DEVIATIONS.md)
- D20: scan redirect target changed to customer.menu per frozen contract (brief expected no change).
- D21: policy registered explicitly via Gate::policy (auto-discovery can't resolve domain namespaces).
- D22: CustomerMenuController has show() + __invoke() delegating to it (satisfies both route styles).
- D23: orders.store no-cookie outcome intentionally changed to inline render; test updated accordingly.

## Notes for successor:
- A4: staff session screen view DOES NOT EXIST yet — create resources/views/admin.tables.session (`admin/tables/session.blade.php`). Data contract: `['table' => DiningTable, 'session' => ?QrSession]`; null session ⇒ render "no active session" state; when present it IS active, with `$session->tokens_count` loaded (loadCount('tokens')) and `$session->closedBy` eager-loaded. Route names: `admin.tables.session.show` / `admin.tables.session.close` (note admin. prefix), URIs `{locale}/admin/tables/{table}/session` and `/close` (POST). close() redirects back with 'status' flash: "No active session for table :number." / "Session for table :number closed." (inline __(), TableController convention).
- Middleware renders at HTTP 200 by design (contract). Anything gated by qr.session without a valid cookie gets the inline view, NOT a redirect to session.expired — write new tests against that. Legacy /session-expired GET route + session.expired view left untouched for old links; CustomerOrderController's redirect fallback remains but is unreachable via HTTP when middleware runs first.
- QrSessionPolicy scopes straight off qr_sessions columns (restaurant_id / branch_id) — no relation loads needed; view gates on 'view-tables', close on 'manage-tables', mirroring TablePolicy shape.
- StaffQrSessionController::show authorizes 'view' only when the table's latest session is usable (isActive()); when no usable session exists only the route-level permission:view-tables protects the endpoint. close(): resolves $table->activeSession() first; none → back+status message (route middleware covers manage-tables); else authorize('close', $session) then CloseQrSessionAction::close($session, auth()->user()) (idempotent).
- HandleQrScanAction remains unused by the controller (brief scoped scan to keep open()); available if A6/A7 want to consolidate.
