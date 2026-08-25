# Phase 4 Frozen Contracts (all agents MUST conform)

## Config (`config/rms.php`)
```php
'qr_session' => [
    'ttl_minutes' => 180,
],
```
Flat `qr_session_ttl_minutes` removed; sole usage (StartQrSessionAction) migrated.

## Schema

**qr_sessions (altered, additive):**
- `restaurant_id` BIGINT UNSIGNED NOT NULL, FK restaurants RESTRICT, backfilled from dining_tables
- `branch_id` BIGINT UNSIGNED NOT NULL, FK branches RESTRICT, backfilled
- `last_activity_at` DATETIME NULL
- `closed_by_user_id` BIGINT UNSIGNED NULL, FK users SET NULL
- `session_token` → NULLable (deprecated; unique index dropped)
- NEW index `(status, expires_at)`
- Keep: existing cols/indexes/timestamps

**qr_session_tokens (new):**
- id PK; `qr_session_id` FK qr_sessions CASCADE; `token_hash` VARCHAR(64) UNIQUE NOT NULL;
  `created_at` only (no updated_at)
- Backfill: one row per legacy session (hash from old session_token, created_at = session.created_at)

## Models

- `QrSessionToken`: `$hidden=['token_hash']`; CREATED_AT only (`const UPDATED_AT = null`);
  belongsTo QrSession.
- `QrSession`: relations `tokens()` hasMany QrSessionToken, `restaurant()`, `branch()`,
  `closedBy()`belongsTo User closed_by_user_id; **enum cast** `'status' => QrSessionStatus::class`;
  STATUS_* consts re-pointed at enum cases for BC; `isActive()` uses enum + expiry;
  fillable: dining_table_id, status, party_size, ip_address, user_agent, expires_at,
  closed_at, last_activity_at, restaurant_id, branch_id, closed_by_user_id.
- `Enums/QrSessionStatus`: string-backed Active/Expired/Closed = active/expired/closed.
- `DiningTable::activeSession(): HasOneOne-style` — hasOne QrSession where status=Active AND expires_at>now.
- Token minting helper lives in A2 action layer: raw `Str::random(64)` → store sha256 hex.

## DTO / Exceptions
- `DTOs/QrScanResultDTO` readonly: status(`Enums/QrScanResultStatus`: NotFound/Unavailable/SessionReady),
  ?DiningTable table, ?Branch branch, ?QrSession session, ?string rawToken; static ctors
  notFound()/unavailable($t,$b)/ready($s,$raw).
- `Exceptions/InvalidQrSessionException|QrSessionExpiredException|QrSessionClosedException`
  extends RuntimeException.

## Actions (final signatures)
```php
ResolveOrCreateSessionAction::execute(DiningTable $table): array{session: QrSession, rawToken: string}
HandleQrScanAction::execute(string $qrToken): QrScanResultDTO          // never throws
ValidateQrSessionAction::execute(string $rawToken): QrSession          // throws the 3 exceptions; lazy-expires stale rows
CloseQrSessionAction::close(QrSession $session, ?User $closedBy = null): QrSession // idempotent when already terminal
```

## Context service
`Services/QrSessionContext` — container `scoped()` binding; `set(QrSession)` then
`session()/table()/branch()/restaurant()` lazy-loaded. Populated by middleware after validation.

## HTTP surface
- Middleware `EnsureValidQrSession`: cookie→Validate→context+throttled last_activity write→next;
  on exceptions render views `customer.session-expired` / `customer.session-closed` directly
  (200), missing/invalid token → `customer.session-expired`. Route('table') cross-check kept.
- Routes added:
  - GET `/customer/menu` name `customer.menu`, middleware [`qr.session`] → CustomerMenuController@show
    (renders view `menu.public` with [branch => context->branch(), categories => forBranch(branch, app locale)])
  - Admin (localized group): GET `/admin/tables/{table}/session` name `tables.session.show`
    middleware `permission:view-tables`; POST `/admin/tables/{table}/session/close` name
    `tables.session.close` permission `manage-tables`. No password.confirm.
- Policy `Policies/QrSessionPolicy`: view/close mirroring TablePolicy two-tier scope +
    view-tables/manage-tables gate.
- Event `Events/QrSessionClosed`(public QrSession $session, public ?int $closedByUserId);
  listener `Listeners/LogQrSessionActivity` logs ONLY ids/timestamps — never tokens/hashes.
- Scan controller: notFound→404; unavailable→404 (D10); ready→redirect `customer.menu` + cookie
  (cookie params unchanged: rms_qr_session, 43200min, httpOnly, lax, secure=prod).

## DO-NOT-TOUCH
`routes/domains/qr.php` scan/session-expired route definitions (names/paths/throttle),
`menu.public` route + `resources/views/menu/public.blade.php` + PublicMenuQueryService,
Phase 1 Auth domain, Phase 2 QR admin endpoints, all migrations pre-existing (additive only).

## Test conventions
Pest; datasets allowed; DB via RefreshDatabase (follow existing test file patterns).
Status assertions use `QrSessionStatus::X->value` or enum identity — NEVER bare strings
against cast attribute.
