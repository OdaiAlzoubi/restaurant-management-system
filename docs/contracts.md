# RMS Domain Contracts (from plan §2.2, §5)

Condensed public contracts. Full detail: `.opencode/RMS_Implementation_Plan.md` §5.
Phase 0 adds only the shared base contracts; per-domain contracts are realized in later phases.

# Layer responsibilities (§2.2)

| Layer | Responsibility | Must NOT do |
|---|---|---|
| **Controller** | Receive HTTP request, delegate to one Action, shape the response (view/redirect/JSON) | Contain business rules, query the database directly |
| **Form Request** | Validate input shape, authorize via Policy | Contain business rules beyond validation |
| **Action** | Represent exactly one use case — orchestration entry point Controllers/Jobs/Console commands call | Be reused for multiple unrelated use cases |
| **Service** | Domain business logic, invariants, calculations | Know about HTTP (`Request`, `response()`) |
| **Repository** | Persistence abstraction (interface → Eloquent impl) | Contain business rules |
| **DTO** | Immutable typed data carrier between layers | Contain behavior beyond simple transformation helpers |
| **Model (Eloquent)** | Table mapping, relationships, casts, scopes, accessors | Contain orchestration/business workflow logic |
| **Event/Listener** | Decouple side effects from the primary action | Be the only path for critical business logic |
| **Policy** | Authorize "can this user do X to this entity" | Duplicate role checks expressible via Spatie permissions |

# Auth (Phase 1)

- **Models:** `App\Shared\Models\User` (HasRoles Spatie trait)
- **Repository:** `UserRepositoryInterface` → `EloquentUserRepository` (email lookup, restaurant-scoped listing)
- **Actions:** `RegisterStaffAction`, `DeactivateUserAction`, `AssignRoleAction`
- **Policies:** `UserPolicy` — only admin/super_admin manage users; no self-elevation
- **Services:** `UserProvisioningService`
- **DTOs:** `LoginDTO`, `RegisterStaffDTO`
- **Events:** `StaffAccountCreated`, `UserRoleChanged` → audit listener
- **Roles & permissions (seeded):**

| Role | Representative permissions |
|---|---|
| `super_admin` | `*` (all) |
| `admin` | manage-users, manage-roles, manage-restaurant, view-restaurant, manage-branches, manage-tables, regenerate-table-qr, manage-menu, view-reports, view-audit-logs, view-tables, view-users, assign-roles, view-menu |
| `manager` | manage-menu, view-reports, manage-tables, view-orders |
| `cashier` | view-orders, record-payment, view-invoice |
| `waiter` | view-orders, update-order-status, view-tables |
| `kitchen_staff` | view-orders, update-order-status (kitchen-scoped) |

> `manage-settings` retired in Phase-2R (replaced by `view-restaurant` /
> `manage-restaurant` on the single `/admin/restaurant` screen).

# Restaurant (Phase 2)

- **Models:** `Restaurant`, `Branch` (soft-deletes, `code` unique per restaurant,
  `effectiveTimezone()` = `branch.timezone ?? restaurant.timezone ?? 'UTC'`),
  `DiningTable` (soft-deletes, `status_reason` nullable)
- **Actions:** `CreateBranchAction`, `CreateTableAction` (token via
  `TableQrTokenGenerator`), `RegenerateTableQrAction`, `UpdateRestaurantAction`,
  `UpdateBranchAction`, `UpdateBranchStatusAction`, `UpdateTableAction`,
  `UpdateTableStatusAction`
- **Services:** `QrCodeGeneratorService` — **dynamic QR, zero disk writes**:
  `previewSvg(DiningTable): string` (SVG) + `downloadPng(DiningTable): StreamedResponse`
  (PNG attachment) + `urlFor(DiningTable)` → `/qr/{qr_token}` (endroid v6);
  `TableQrTokenGenerator` — `generate()` (`rms.qr.token_length`, default 48) +
  `generateUnique(callable $persist)` (bounded retry on SQL 23000)
- **Repositories:** `BranchRepositoryInterface`, `TableRepositoryInterface`
- **Policies:** `RestaurantPolicy` (view/update, restaurant-scoped), `BranchPolicy`
  (restaurant-scoped), `TablePolicy` (two-tier restaurant + branch scope; abilities
  `viewAny/view/create/update/updateStatus/delete/regenerate`)
- **Permission contract (Phase-2R):** QR regeneration = `regenerate-table-qr`
  (**admin-only**, route also guarded by `password.confirm`); QR preview/download =
  `view-tables`; settings screen = `view-restaurant`/`manage-restaurant`
- **Event:** `TableQrRegenerated(DiningTable, ?User $actor, ?string $previousTokenHash)`
  → `LogTableQrAuditListener` records `previous_token_hash` = SHA-256 of the OLD token
  (never plaintext) via `AuditLogService`

# Menu (Phase 3)

- **Models:** `MenuCategory`, `MenuItem` (both use `HasTranslations` on `name`/`description`), `MenuItemAddon`
- **Actions:** `CreateMenuCategoryAction`, `CreateMenuItemAction`, `UpdateMenuItemAction`, `ToggleItemAvailabilityAction`, `ReorderCategoriesAction`
- **Services:** `MenuAvailabilityService` (single source of "can this item be ordered now"), `MenuImageService` (delegates to `MediaStorageService`)
- **Repositories:** `MenuCategoryRepositoryInterface`, `MenuItemRepositoryInterface` (with `activeForRestaurant()` scope)
- **Public read path:** `PublicMenuController` — locale-aware via `app()->getLocale()` from session or `?lang=`, cached briefly per restaurant
- **Events:** `MenuItemAvailabilityChanged` (invalidates cache)

# QRSession (Phase 4)

- **Models:** `QrSession`
- **Repositories:** `QrSessionRepositoryInterface`
- **Actions:** `StartQrSessionAction`, `ValidateQrSessionAction`, `CloseQrSessionAction`
- **Services:** `QrSessionService`, `QrSessionStateMachine`
- **Middleware:** `EnsureValidQrSession`, registered as route alias `qr.session`
- **Jobs:** `ExpireStaleQrSessionsJob` (every 5 min; also flips `dining_tables.status` back to `available` when no active orders)
- **DTOs:** `QrSessionDTO`
- **Flow:** scan → resolve table by `qr_token` (404 if unknown/inactive) → reuse same-client active session or create new (`Str::random(64)` hashed in DB, raw in HttpOnly+Secure+SameSite=Lax cookie), `expires_at = now + config('rms.qr_session_ttl_minutes')` (default 180) → every downstream request passes `qr.session` middleware (missing/expired/mismatched-table rejected) → `PaymentCompleted` listener closes session (`closed`, `closed_at`); closed never reactivates.

## QrSessionStateMachine (§5.4)
| From | To |
|---|---|
| active | expired |
| active | closed |

All other transitions throw `InvalidStateTransitionException`.
Rate limit: scan endpoint throttled per IP `throttle:qr-scan` (30/min).

# Orders (Phase 5)

- **Models:** `Order`, `OrderItem`, `OrderStatusHistory`
- **Enums:** `OrderStatus` = `Pending`, `Accepted`, `Preparing`, `Ready`, `Served`, `Completed`, `Cancelled`
- **Actions:** `PlaceOrderAction` (validates QR session active + table matches, snapshots prices/names, computes totals via `OrderPricingService`, persists Order+Items in a DB transaction with `lockForUpdate`, dispatches `OrderPlaced`), `AddItemsToOrderAction` (pending/accepted only), `TransitionOrderStatusAction`, `CancelOrderAction`
- **Service:** `OrderPricingService` (only place for subtotal/tax/service-charge/discount/total math)
- **Repositories:** `OrderRepositoryInterface`, `OrderItemRepositoryInterface`
- **DTOs:** `PlaceOrderDTO`, `OrderItemDTO`
- **Events → Listeners:** `OrderPlaced` → `NotifyKitchenListener`, `RecordOrderHistoryListener`; `OrderStatusChanged` → `RecordOrderHistoryListener`, `AuditLogListener`
- **Concurrency:** `DB::transaction()` + `lockForUpdate()` on the Order row for status transitions.

## OrderStateMachine (§5.5)
```
pending    → accepted, cancelled
accepted   → preparing, cancelled
preparing  → ready
ready      → served
served     → completed
completed  → (terminal)
cancelled  → (terminal)
```
`cancelled` only reachable from pending/accepted; otherwise manager override via permission-gated `ForceCancelOrderAction`. Illegal → `InvalidStateTransitionException`.

# Kitchen (Phase 6)

- **Controller:** `KitchenBoardController@index` — JSON polling (refreshed ~5s client-side), orders with status `accepted/preparing/ready`, grouped by table
- **Actions:** `AcceptOrderAction`, `MarkOrderPreparingAction`, `MarkItemReadyAction` (updates `order_items.item_status`; when all items ready, auto-transitions parent Order to `ready`)
- **Services:** `KitchenQueueService` (older-first ordering, prep-time urgency flags)
- **Policies:** kitchen role only kitchen-legal transitions (`accepted→preparing→ready`), never served/completed/cancelled

# Payment (Phase 8)

- **Contract:** `PaymentGatewayInterface { charge(PaymentDTO $dto): PaymentResultDTO; refund(Payment $payment): PaymentResultDTO; }`
- **Gateways:** `CashPaymentGateway` (immediate `completed`), `ManualCardPaymentGateway` (cashier confirms terminal success, marks `completed`, optional reference). Future stubs: `StripePaymentGateway`, `PayPalPaymentGateway` (populate `payment_gateway_logs`).
- **Factory:** `PaymentGatewayFactory::make(PaymentMethod $method): PaymentGatewayInterface` — `match` resolved from container, bound in `PaymentServiceProvider`
- **DTOs:** `PaymentDTO`, `PaymentResultDTO`
- **Models:** `Payment`
- **Enums:** `PaymentMethod` = `cash`, `card_manual`, `stripe`, `paypal`; `PaymentStatus` = `pending`, `completed`, `failed`, `refunded`
- **Action/Service:** `RecordPaymentAction` → `PaymentService::process()` → on success dispatches `PaymentCompleted` (closes QR session, Order → `completed`, invoice data)
- **Controllers:** `CashierPaymentController`, `InvoiceController`

# Reporting (Phase 9)

- **Models:** `DailySalesSummary`
- **Services:** `SalesReportService` (revenue by day/week/month, branch filter), `PopularItemsService`, `DashboardMetricsService`
- **Job:** `GenerateDailySalesSummaryJob` (nightly → `daily_sales_summaries`)
- **Controllers:** `DashboardController`, `SalesReportController` (+ CSV export)
- **Repositories:** `DailySalesSummaryRepositoryInterface`

# Shared

- **Contracts:** `StateMachineInterface` (`can(string $from, string $to): bool`, `transition(string $from, string $to): void`), `RepositoryInterface` (find/all/create/update/delete)
- **Support:** `AbstractStateMachine` (holds `$allowedTransitions`), `ApiResponse`
- **DTOs:** `BaseDTO` (`toArray()`, `static fromArray()`, readonly props in subclasses)
- **Helpers:** `MoneyHelper` (`formatMoney`, `roundMoney`), `OrderNumberGenerator`
- **Exceptions:** `DomainException`, `InvalidStateTransitionException`, `QrSessionExpiredException`
- **Models:** `User`
- **Services:** `MediaStorageService` (upload re-encode via Intervention, UUID filename, public disk), `AuditLogService`

# Enums reference

- `orders.status`: pending, accepted, preparing, ready, served, completed, cancelled
- `order_items.item_status`: pending, preparing, ready, served
- `qr_sessions.status`: active, expired, closed
- `dining_tables.status`: available, occupied, reserved, inactive
- `orders.placed_by`: customer, waiter
- `order_status_histories.changed_by_type`: system, staff, customer
- `payments.method`: cash, card_manual, stripe, paypal
- `payments.status`: pending, completed, failed, refunded

# Config keys (config/rms.php)

- `rms.qr_session_ttl_minutes` = 180 (seconds? minutes: **minutes**)
- `rms.order_number_prefix` = 'RMS'
- `rms.default_tax_rate` = 0
- `rms.default_service_charge_rate` = 0
- `rms.qr.public_route_prefix` = 'qr' (Phase-2R — public scan URL base)
- `rms.qr.token_length` = 48 (Phase-2R — `TableQrTokenGenerator` length)
- `rms.qr.format` = 'png' (Phase-2R)