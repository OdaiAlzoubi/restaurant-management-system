# RMS Roadmap

Future-proofing items for the Restaurant Management System. This file is the
living companion to **§13 (Future Scalability Roadmap)** of
[`.opencode/RMS_Implementation_Plan.md`](../.opencode/RMS_Implementation_Plan.md).
The codebase is deliberately seeded with the seams needed for each item — no
existing migration or domain contract changes when these are activated.

## 1. True multi-tenancy

Every table is already scoped by `restaurant_id`/`branch_id`. Activation work:

1. `TenantScope` global scope on every domain model.
2. `ResolveTenant` middleware (subdomain or authenticated-user based).
3. If isolation beyond row-level scoping is needed, evaluate `stancl/tenancy`
   (database-per-tenant). No migration changes required.

## 2. Real-time push (Laravel Reverb) — stub shipped

Replace the kitchen-board and order-tracking HTTP polling with Echo/Reverb
subscriptions. `OrderPlaced`/`OrderStatusChanged` already fire (audit/history
listeners exist), so enabling broadcasting is:

```php
// Make events implement ShouldBroadcast + set a channel, then:
//   composer require laravel/reverb && php artisan reverb:install
// Uncomment the 'reverb' connection in config/broadcasting.php and swap the
// polling loop for an Echo listener.
```

## 3. Live payment gateways — stubs shipped

`app/Domains/Payment/Gateways/StripePaymentGateway.php` and
`PayPalPaymentGateway.php` implement `PaymentGatewayInterface` fully but throw
until wired. Going live:

1. Implement the real API calls in each gateway.
2. Add the `PaymentMethod` enum case + a `match` arm in
   `PaymentGatewayFactory::make()`.
3. No changes to `PaymentService`, Actions, or UI.

## 4. Cloud file storage

`MediaStorageService` isolates every upload/read call. Switch by setting
`FILESYSTEM_DISK=s3` and filling the `s3` disk credentials (present in
`config/filesystems.php`). No application code changes.

## 5. Native mobile / tablet apps

The domain layer (Actions/Services/DTOs) is transport-agnostic. Add a
Sanctum-protected JSON API surface reusing the same Actions the Blade
controllers call today.

## 6. POS / inventory integration

A new `Domains/Inventory` module can subscribe to `OrderPlaced`/
`OrderStatusChanged` to decrement stock without touching the Orders module.

## 7. Customer accounts & loyalty

Currently anonymous QR sessions; a future `Domains/Loyalty` module can link a
`qr_sessions` row to an authenticated customer (`customers` table, separate
from staff `users`).

## 8. Advanced analytics / BI export

`daily_sales_summaries` is a pre-aggregated feed that can be piped into an
external BI tool or data warehouse without touching transactional tables.

## 9. Multi-currency

`restaurants.currency_code` already exists; per-branch currency and FX-aware
reporting is a Reporting-module enhancement, not a schema rework.

---

## Deployment & operations reference

- Go-live checklist + secret inventory: [`deploy/SECRETS_CHECKLIST.md`](../deploy/SECRETS_CHECKLIST.md)
- Smoke test: [`deploy/smoke-test.sh`](../deploy/smoke-test.sh)
- Nginx / PHP-FPM / Supervisor / cron / backups: [`deploy/`](../deploy)
- Production env template: [`.env.production.example`](../.env.production.example)