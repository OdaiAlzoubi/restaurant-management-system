# Restaurant Management System (RMS)
## Software Implementation Plan — Laravel 12

**Prepared for:** AI Developer Agent (execution) / Engineering Team (review)
**Prepared as:** Principal Software Architect deliverable
**Stack:** Laravel 12, PHP 8.2+, MySQL 8, Blade, Bootstrap 5, Vanilla JS
**Scope:** V1 single-restaurant, multi-branch-ready, multi-tenant-ready data model

---

## How to Use This Document

This plan is written so an AI Developer Agent (or a human engineer) can implement the system phase by phase without needing further architectural decisions. Each module section defines *what* to build; the Task Breakdown defines *in what order*; the Database Design Plan defines the *schema contract* everything else is built against. Where a decision was not fully specified in the original brief, an explicit assumption is stated and a recommendation is made — treat these as accepted defaults unless the product owner overrides them.

---

## Table of Contents

1. Project Analysis Summary
2. Recommended Architecture
3. Folder Structure
4. Database Design Plan
5. Module Implementation Plan
6. Development Phases
7. Task Breakdown
8. Dependency Order
9. Testing Strategy
10. Security Plan
11. Deployment Plan
12. Risks and Mitigation
13. Future Scalability Roadmap

---

## 1. Project Analysis Summary

### 1.1 Starting point

No existing repository or codebase was provided alongside these requirements — only the project brief. This plan therefore assumes a **freshly created, unmodified Laravel 12 skeleton** (`laravel new rms`, no scaffolding installed yet). If an actual partially-built codebase exists, the AI Developer Agent's first task before Phase 0 is a **codebase audit**: read `composer.json`, `routes/`, `app/Models`, and `database/migrations` to reconcile real state against the assumptions below, and flag any conflicts before proceeding.

### 1.2 Explicit assumptions (accepted defaults)

| # | Topic | Assumption / Decision | Rationale |
|---|-------|------------------------|-----------|
| A1 | PHP version | PHP 8.2+ (Laravel 12 requires ^8.2) | Brief said "PHP 8+"; Laravel 12's actual floor is 8.2 |
| A2 | Auth backend | **Laravel Fortify** (headless) + fully custom Bootstrap 5 Blade views | Fortify gives login/registration/password-reset/2FA logic without shipping Tailwind scaffolding (Breeze's default), keeping the frontend 100% Bootstrap 5 as required |
| A3 | Authorization | spatie/laravel-permission, wrapped behind domain Policies (never call Spatie methods directly from Controllers) | Keeps Spatie an infrastructure detail, not a leaked dependency across the app |
| A4 | Translations | spatie/laravel-translatable, JSON columns on the row itself (no separate `*_translations` tables) | Matches the required package; simplest, fastest for a 2-language V1 that must extend to more languages |
| A5 | Testing framework | Pest (PHP) on top of PHPUnit | Laravel 12's installer default; more readable domain tests |
| A6 | Real-time | Short-interval polling (5–8s) via `fetch()`, no Livewire/WebSockets in V1 | Matches brief; Reverb path is pre-wired (see §13) |
| A7 | Queue/session/cache | `database` driver for V1 (queue, session, cache), config-swappable to `redis` later | Zero extra infra to stand up V1; one-line env change to scale later |
| A8 | Multi-tenancy | Not activated in V1. Schema carries `restaurant_id`/`branch_id` everywhere; no tenant-isolation middleware yet | Brief explicitly says "single restaurant V1" but "prepare for future SaaS" |
| A9 | File storage | Local `public` disk in V1, behind a `MediaStorageService` abstraction | Brief requires local now, S3-ready abstraction later |
| A10 | Payments V1 | Cash + manual card entry only, both implemented via `PaymentGatewayInterface` | Strategy pattern requested explicitly |

### 1.3 Scope confirmation

- **In scope for V1:** one restaurant, one-or-more branches, QR-per-table ordering, full order lifecycle, kitchen board, waiter/cashier workflows, manager reporting, admin RBAC/settings, EN/AR localization.
- **Out of scope for V1 (designed for, not built):** live payment gateways (Stripe/PayPal), WebSocket/Reverb push updates, true multi-tenant isolation, native mobile apps, loyalty/CRM.

### 1.4 Key architectural decisions locked in

1. Domain-oriented folder structure (`app/Domains/*`) instead of Laravel's default flat `app/Http`, `app/Models`.
2. Controllers are **thin**: validate via Form Request → call one Action → return a response. No business logic in Controllers or Models.
3. All cross-layer data transfer uses **DTOs**, never raw `Request` or `array` payloads passed into Services.
4. All persistence goes through **Repository interfaces**; Eloquent is an implementation detail bound in a domain Service Provider.
5. Order and QR Session lifecycles are governed by explicit **state machine classes** — no scattered `if ($status === '...')` logic.
6. Every state change and sensitive action **fires a domain Event**, consumed by Listeners for side effects (history logging, audit logging, notifications).

---

## 2. Recommended Architecture

### 2.1 Layered flow

```
HTTP Request
   │
   ▼
Route  ──────────────►  Controller (thin)
                              │
                              ▼
                        Form Request (validates + authorizes via Policy/Gate)
                              │
                              ▼
                        Action (single use-case, e.g. PlaceOrderAction)
                              │
                    ┌─────────┴─────────┐
                    ▼                   ▼
               Service            Repository Interface
          (business rules,             │
           orchestration)              ▼
                    │            Eloquent Repository
                    │            (implementation)
                    ▼                   │
              DTO / Event               ▼
                    │               MySQL
                    ▼
              Controller returns View / JSON
```

### 2.2 Layer responsibilities

| Layer | Responsibility | Must NOT do |
|---|---|---|
| **Controller** | Receive HTTP request, delegate to one Action, shape the response (view/redirect/JSON) | Contain business rules, query the database directly |
| **Form Request** | Validate input shape, authorize via Policy | Contain business rules beyond validation |
| **Action** | Represent exactly one use case (`PlaceOrderAction`, `TransitionOrderStatusAction`) — the orchestration entry point Controllers/Jobs/Console commands call | Be reused for multiple unrelated use cases |
| **Service** | Domain business logic, invariants, calculations (e.g. `OrderPricingService`, `QrSessionService`) | Know about HTTP (`Request`, `response()`) |
| **Repository** | Persistence abstraction (`OrderRepositoryInterface` → `EloquentOrderRepository`) | Contain business rules |
| **DTO** | Immutable typed data carrier between layers | Contain behavior beyond simple transformation helpers |
| **Model (Eloquent)** | Table mapping, relationships, casts, scopes, accessors | Contain orchestration/business workflow logic |
| **Event/Listener** | Decouple side effects from the primary action | Be the *only* path for critical business logic (side effects must be non-essential to the core transaction) |
| **Policy** | Authorize "can this user do X to this entity" | Duplicate role checks already expressible via Spatie permissions |

### 2.3 Design patterns and where they are used

| Pattern | Where | Why |
|---|---|---|
| **Repository** | One interface + Eloquent implementation per aggregate root (Restaurant, Branch, Table, MenuItem, Order, Payment, QrSession) | Swappable persistence, mockable in unit tests, keeps Eloquent out of Services |
| **Service** | `OrderPricingService`, `QrSessionService`, `MenuAvailabilityService`, `ReportingService` | Encapsulate business rules independent of transport (HTTP/CLI/Queue) |
| **DTO** | `PlaceOrderDTO`, `OrderItemDTO`, `MenuItemDTO`, `QrSessionDTO`, `PaymentDTO` | Type-safe, explicit contracts between layers; avoids "array soup" |
| **Strategy** | `PaymentGatewayInterface` with `CashPaymentGateway`, `ManualCardPaymentGateway`, (future) `StripePaymentGateway`, `PayPalPaymentGateway` | Add payment providers without touching `PaymentService` or Order code |
| **Factory** | `PaymentGatewayFactory::make(PaymentMethod $method)`, `NotificationChannelFactory` | Centralize object construction/selection logic implied by the Strategy pattern |
| **State** | `OrderStateMachine`, `QrSessionStateMachine` | Enforce legal transitions only; single source of truth for lifecycle rules |
| **Observer / Event** | `OrderStatusChanged`, `OrderPlaced`, `PaymentCompleted`, `QrSessionExpired`, `MenuItemAvailabilityChanged` + Listeners | Decouple audit logging, history tracking, and future notifications from core actions |
| **Dependency Injection** | Constructor injection of Repository/Service interfaces everywhere; bound in `Domains/{X}/Providers/{X}ServiceProvider.php` | Testability, inversion of control, SOLID's D |
| **Facade/Adapter** | `MediaStorageService` wrapping `Storage::disk()` | Isolates future local→S3 migration to one class |

### 2.4 SOLID mapping (brief justification)

- **S**ingle Responsibility — one Action = one use case; one Service = one bounded set of business rules.
- **O**pen/Closed — new payment gateways or notification channels are added by implementing an interface, not editing existing classes.
- **L**iskov Substitution — any `PaymentGatewayInterface` implementation is interchangeable by `PaymentService`.
- **I**nterface Segregation — narrow repository interfaces per aggregate, not one giant `RepositoryInterface`.
- **D**ependency Inversion — Controllers/Actions depend on interfaces (`OrderRepositoryInterface`), never on `EloquentOrderRepository` directly.

---

## 3. Folder Structure

```
app/
├── Domains/
│   ├── Auth/
│   │   ├── Actions/            (LoginAction, LogoutAction, RegisterStaffAction, ResetPasswordAction)
│   │   ├── DTOs/                (LoginDTO, RegisterStaffDTO)
│   │   ├── Http/
│   │   │   ├── Controllers/     (LoginController, RegisteredUserController, PasswordResetController)
│   │   │   └── Requests/        (LoginRequest, RegisterStaffRequest)
│   │   ├── Policies/            (UserPolicy)
│   │   ├── Providers/           (AuthServiceProvider — Fortify actions binding)
│   │   ├── Repositories/        (UserRepositoryInterface, EloquentUserRepository)
│   │   └── Services/            (UserProvisioningService)
│   │
│   ├── Restaurant/
│   │   ├── Actions/             (CreateBranchAction, CreateTableAction, RegenerateTableQrAction)
│   │   ├── DTOs/                (BranchDTO, TableDTO)
│   │   ├── Http/Controllers/    (RestaurantController, BranchController, TableController)
│   │   ├── Http/Requests/
│   │   ├── Models/               (Restaurant, Branch, DiningTable)
│   │   ├── Policies/            (BranchPolicy, TablePolicy)
│   │   ├── Providers/
│   │   ├── Repositories/
│   │   └── Services/            (QrCodeGeneratorService)
│   │
│   ├── Menu/
│   │   ├── Actions/             (CreateMenuItemAction, ToggleItemAvailabilityAction, ReorderCategoriesAction)
│   │   ├── DTOs/                (MenuItemDTO, MenuCategoryDTO)
│   │   ├── Http/Controllers/    (CategoryController, MenuItemController, PublicMenuController)
│   │   ├── Http/Requests/
│   │   ├── Models/               (MenuCategory, MenuItem, MenuItemAddon)
│   │   ├── Policies/
│   │   ├── Providers/
│   │   ├── Repositories/
│   │   └── Services/             (MenuAvailabilityService, MenuImageService)
│   │
│   ├── QRSession/
│   │   ├── Actions/              (StartQrSessionAction, ValidateQrSessionAction, CloseQrSessionAction)
│   │   ├── DTOs/                 (QrSessionDTO)
│   │   ├── Http/Controllers/     (QrScanController, QrSessionController)
│   │   ├── Http/Middleware/      (EnsureValidQrSession)
│   │   ├── Models/                (QrSession)
│   │   ├── Providers/
│   │   ├── Repositories/
│   │   ├── Services/              (QrSessionService, QrSessionStateMachine)
│   │   └── Jobs/                  (ExpireStaleQrSessionsJob)
│   │
│   ├── Orders/
│   │   ├── Actions/               (PlaceOrderAction, TransitionOrderStatusAction, CancelOrderAction, AddItemsToOrderAction)
│   │   ├── DTOs/                  (PlaceOrderDTO, OrderItemDTO)
│   │   ├── Enums/                  (OrderStatus)
│   │   ├── Http/Controllers/      (CustomerOrderController, OrderTrackingController, WaiterOrderController)
│   │   ├── Http/Requests/
│   │   ├── Models/                 (Order, OrderItem, OrderStatusHistory)
│   │   ├── Policies/               (OrderPolicy)
│   │   ├── Providers/
│   │   ├── Repositories/
│   │   └── Services/               (OrderPricingService, OrderStateMachine)
│   │
│   ├── Kitchen/
│   │   ├── Actions/                (AcceptOrderAction, MarkItemReadyAction, MarkOrderPreparingAction)
│   │   ├── Http/Controllers/       (KitchenBoardController)
│   │   ├── Policies/
│   │   ├── Providers/
│   │   └── Services/                (KitchenQueueService)
│   │
│   ├── Payment/
│   │   ├── Actions/                 (RecordPaymentAction, RefundPaymentAction)
│   │   ├── Contracts/                (PaymentGatewayInterface)
│   │   ├── DTOs/                     (PaymentDTO)
│   │   ├── Enums/                    (PaymentMethod, PaymentStatus)
│   │   ├── Gateways/                 (CashPaymentGateway, ManualCardPaymentGateway, StripePaymentGateway[stub], PayPalPaymentGateway[stub])
│   │   ├── Factories/                (PaymentGatewayFactory)
│   │   ├── Http/Controllers/         (CashierPaymentController, InvoiceController)
│   │   ├── Models/                    (Payment)
│   │   ├── Policies/
│   │   ├── Providers/
│   │   └── Services/                  (PaymentService)
│   │
│   └── Reporting/
│       ├── Http/Controllers/          (DashboardController, SalesReportController)
│       ├── Models/                     (DailySalesSummary)
│       ├── Providers/
│       ├── Repositories/
│       └── Services/                   (SalesReportService, PopularItemsService, DashboardMetricsService)
│
├── Shared/
│   ├── Contracts/                      (RepositoryInterface base, StateMachineInterface)
│   ├── DTOs/                            (BaseDTO)
│   ├── Enums/                           (Locale)
│   ├── Events/                          (Cross-domain events if any)
│   ├── Exceptions/                      (DomainException, InvalidStateTransitionException, QrSessionExpiredException)
│   ├── Helpers/                         (MoneyHelper, OrderNumberGenerator)
│   ├── Models/                          (User — shared across Auth/Restaurant/Orders)
│   ├── Support/                         (ApiResponse, AbstractStateMachine)
│   └── Services/                        (MediaStorageService, AuditLogService)
│
└── Providers/
    ├── AppServiceProvider.php
    ├── DomainServiceProvider.php        (aggregates & registers all Domains/*/Providers/*ServiceProvider)
    └── RouteServiceProvider.php

routes/
├── web.php                              (requires all domains/*.php)
└── domains/
    ├── auth.php
    ├── restaurant.php
    ├── menu.php
    ├── qr.php
    ├── orders.php
    ├── kitchen.php
    ├── payment.php
    └── reporting.php

resources/
├── views/
│   ├── layouts/                         (app.blade.php, guest.blade.php, dashboard.blade.php)
│   ├── components/                      (bootstrap-based Blade components: status-badge, price, language-switcher)
│   ├── customer/                        (menu, cart, order-tracking)
│   ├── kitchen/
│   ├── waiter/
│   ├── cashier/
│   ├── manager/
│   ├── admin/
│   └── auth/
└── lang/
    ├── en/
    └── ar/

database/
├── migrations/
├── seeders/                             (RolePermissionSeeder, DemoRestaurantSeeder, MenuSeeder)
└── factories/

tests/
├── Unit/Domains/{Auth,Restaurant,Menu,QRSession,Orders,Kitchen,Payment,Reporting}/
└── Feature/Domains/{Auth,Restaurant,Menu,QRSession,Orders,Kitchen,Payment,Reporting}/

config/
├── permission.php                       (spatie/laravel-permission)
├── translatable.php                     (spatie/laravel-translatable)
└── rms.php                              (custom: qr_session_ttl_minutes, order_number_prefix, tax_rate, service_charge_rate)
```

**Autoloading note:** add a PSR-4 map entry in `composer.json` — `"App\\Domains\\": "app/Domains/"` is already covered by the default `"App\\": "app/"` mapping, so no extra composer changes are required; just follow the namespace-matches-path convention (`App\Domains\Orders\Services\OrderPricingService` → `app/Domains/Orders/Services/OrderPricingService.php`).

---

## 4. Database Design Plan

### 4.1 Conventions

- All tables: `id` (BIGINT UNSIGNED, PK, auto-increment), `created_at`, `updated_at` (and `deleted_at` where soft-deletes noted).
- All monetary columns: `DECIMAL(10,2)`.
- All FKs: `UNSIGNED BIGINT`, `ON DELETE RESTRICT` by default unless stated (prevents silent data loss); `ON DELETE CASCADE` only where explicitly noted (child records with no independent meaning, e.g. order items).
- Every table that scopes data to a tenant carries `restaurant_id` (and `branch_id` where relevant) even in V1, to make the future multi-tenant cut-over an additive change (add a global scope + middleware) rather than a schema migration.
- Translatable columns (`spatie/laravel-translatable`) are `JSON` columns storing `{"en": "...", "ar": "..."}`; no separate translation tables.

### 4.2 Entity relationship overview (textual)

```
restaurants 1─────* branches 1─────* dining_tables 1─────* qr_sessions
     │                                                          │
     │                                                          │
     1                                                          *
     *                                                       orders
menu_categories 1───* menu_items                                │
                          │                                     *
                          *                                order_items
                       order_items ◄──────────────────────────┘
                                                                 
orders 1───* order_status_histories
orders 1───* payments
users *───* roles (spatie), users *───* permissions (spatie)
users 1───* audit_logs (nullable actor)
restaurants 1───* users (staff scoping)
```

### 4.3 Table specifications

#### restaurants
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | JSON | translatable, not null |
| slug | VARCHAR(255) | unique, not null |
| logo_path | VARCHAR(255) | nullable |
| default_locale | VARCHAR(5) | default `en` |
| supported_locales | JSON | e.g. `["en","ar"]` |
| currency_code | CHAR(3) | default `USD` |
| tax_rate | DECIMAL(5,2) | default `0.00` |
| service_charge_rate | DECIMAL(5,2) | default `0.00` |
| is_active | BOOLEAN | default true |
| timestamps | | |

#### branches
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id, cascade on delete |
| name | JSON | translatable |
| address | VARCHAR(500) | nullable |
| phone | VARCHAR(30) | nullable |
| timezone | VARCHAR(50) | default `UTC` |
| is_active | BOOLEAN | default true |
| timestamps | | |

Indexes: `INDEX(restaurant_id)`

#### dining_tables
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| branch_id | BIGINT UNSIGNED | FK → branches.id, cascade on delete |
| table_number | VARCHAR(20) | not null |
| qr_token | VARCHAR(64) | **unique, not null** — permanent table identifier encoded in the QR image |
| qr_image_path | VARCHAR(255) | nullable |
| seats_count | SMALLINT UNSIGNED | default 4 |
| status | ENUM(`available`,`occupied`,`reserved`,`inactive`) | default `available` |
| timestamps | | |

Indexes: `UNIQUE(qr_token)`, `UNIQUE(branch_id, table_number)`, `INDEX(branch_id, status)`

> **Design note (QR permanence):** `qr_token` is generated once at table creation and never rotated by normal operation — this is what makes the printed QR code permanent, exactly as required. What *does* rotate is the **`qr_sessions` row** created each time the code is scanned (see below). The QR encodes only `qr_token`; it never encodes session or customer data.

#### users
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id, **nullable** (nullable to allow a future super-admin with no single restaurant) |
| branch_id | BIGINT UNSIGNED | FK → branches.id, nullable |
| name | VARCHAR(255) | not null |
| email | VARCHAR(255) | unique, not null |
| phone | VARCHAR(30) | nullable |
| password | VARCHAR(255) | not null (hashed) |
| locale | VARCHAR(5) | default `en` |
| is_active | BOOLEAN | default true |
| last_login_at | TIMESTAMP | nullable |
| two_factor_secret / two_factor_recovery_codes | TEXT | nullable (Fortify) |
| email_verified_at | TIMESTAMP | nullable |
| remember_token | VARCHAR(100) | nullable |
| deleted_at | TIMESTAMP | nullable (soft delete) |
| timestamps | | |

Plus Spatie's standard tables, generated by its own migration (not hand-written): `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

**Seeded roles:** `super_admin`, `admin`, `manager`, `cashier`, `waiter`, `kitchen_staff`.
Customers are **not** `users` rows — they interact anonymously through a `qr_sessions` token (see §5.4), keeping the RBAC table clean and avoiding unnecessary PII collection.

#### menu_categories
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| name | JSON | translatable |
| description | JSON | translatable, nullable |
| sort_order | SMALLINT UNSIGNED | default 0 |
| is_active | BOOLEAN | default true |
| timestamps | | |

Indexes: `INDEX(restaurant_id, sort_order)`

#### menu_items
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| menu_category_id | BIGINT UNSIGNED | FK → menu_categories.id |
| name | JSON | translatable |
| description | JSON | translatable, nullable |
| price | DECIMAL(10,2) | not null |
| image_path | VARCHAR(255) | nullable |
| is_available | BOOLEAN | default true |
| preparation_time_minutes | SMALLINT UNSIGNED | nullable |
| sort_order | SMALLINT UNSIGNED | default 0 |
| deleted_at | TIMESTAMP | nullable (soft delete — never hard-delete items referenced by past orders) |
| timestamps | | |

Indexes: `INDEX(menu_category_id, is_available)`

#### menu_item_addons  *(optional, enables extras/add-ons; include in V1 schema even if UI ships later)*
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| menu_item_id | BIGINT UNSIGNED | FK → menu_items.id, cascade on delete |
| name | JSON | translatable |
| price | DECIMAL(10,2) | default 0.00 |
| is_active | BOOLEAN | default true |
| timestamps | | |

#### qr_sessions
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| dining_table_id | BIGINT UNSIGNED | FK → dining_tables.id |
| session_token | VARCHAR(100) | **unique, not null** — cryptographically random per-visit token, stored client-side (cookie), never the same as `qr_token` |
| status | ENUM(`active`,`expired`,`closed`) | default `active` |
| party_size | SMALLINT UNSIGNED | nullable |
| ip_address | VARCHAR(45) | nullable |
| user_agent | VARCHAR(255) | nullable |
| expires_at | TIMESTAMP | not null |
| closed_at | TIMESTAMP | nullable |
| timestamps | | |

Indexes: `UNIQUE(session_token)`, `INDEX(dining_table_id, status)`

#### orders
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| branch_id | BIGINT UNSIGNED | FK → branches.id |
| dining_table_id | BIGINT UNSIGNED | FK → dining_tables.id |
| qr_session_id | BIGINT UNSIGNED | FK → qr_sessions.id, nullable (null when a waiter places the order manually) |
| order_number | VARCHAR(30) | unique, not null (e.g. `RMS-20260727-0001`) |
| status | ENUM(`pending`,`accepted`,`preparing`,`ready`,`served`,`completed`,`cancelled`) | default `pending` |
| placed_by | ENUM(`customer`,`waiter`) | not null |
| waiter_id | BIGINT UNSIGNED | FK → users.id, nullable |
| subtotal | DECIMAL(10,2) | not null |
| tax_amount | DECIMAL(10,2) | default 0.00 |
| service_charge_amount | DECIMAL(10,2) | default 0.00 |
| discount_amount | DECIMAL(10,2) | default 0.00 |
| total_amount | DECIMAL(10,2) | not null |
| notes | VARCHAR(500) | nullable |
| timestamps | | |

Indexes: `UNIQUE(order_number)`, `INDEX(dining_table_id, status)`, `INDEX(restaurant_id, created_at)`, `INDEX(status)`

#### order_items
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, **cascade** on delete |
| menu_item_id | BIGINT UNSIGNED | FK → menu_items.id, **restrict** on delete |
| item_name_snapshot | JSON | copy of translatable name at order time (protects history if the item is later renamed/deleted) |
| unit_price | DECIMAL(10,2) | not null (price snapshot, protects history from future price changes) |
| quantity | SMALLINT UNSIGNED | not null, default 1 |
| addons_snapshot | JSON | nullable — selected add-ons with their price at order time |
| line_subtotal | DECIMAL(10,2) | not null |
| item_status | ENUM(`pending`,`preparing`,`ready`,`served`) | default `pending` — allows the kitchen to progress items independently within one order |
| notes | VARCHAR(255) | nullable |
| timestamps | | |

Indexes: `INDEX(order_id)`, `INDEX(menu_item_id)`

#### order_status_histories
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, cascade on delete |
| from_status | VARCHAR(20) | nullable |
| to_status | VARCHAR(20) | not null |
| changed_by_user_id | BIGINT UNSIGNED | FK → users.id, nullable (null = system/customer) |
| changed_by_type | ENUM(`system`,`staff`,`customer`) | not null |
| note | VARCHAR(255) | nullable |
| created_at | TIMESTAMP | |

Indexes: `INDEX(order_id, created_at)`

#### payments
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| method | ENUM(`cash`,`card_manual`,`stripe`,`paypal`) | not null |
| status | ENUM(`pending`,`completed`,`failed`,`refunded`) | default `pending` |
| amount | DECIMAL(10,2) | not null |
| transaction_reference | VARCHAR(100) | nullable (gateway reference for future online methods) |
| paid_by_user_id | BIGINT UNSIGNED | FK → users.id, nullable (cashier who recorded it) |
| paid_at | TIMESTAMP | nullable |
| timestamps | | |

Indexes: `INDEX(order_id)`, `INDEX(restaurant_id, status)`

#### payment_gateway_logs  *(future-proofing; used once online gateways ship)*
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| payment_id | BIGINT UNSIGNED | FK → payments.id, cascade on delete |
| gateway | VARCHAR(50) | not null |
| request_payload | JSON | nullable |
| response_payload | JSON | nullable |
| created_at | TIMESTAMP | |

#### daily_sales_summaries  *(reporting cache, populated by a scheduled job)*
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| branch_id | BIGINT UNSIGNED | FK → branches.id |
| summary_date | DATE | not null |
| total_orders | INT UNSIGNED | default 0 |
| total_items_sold | INT UNSIGNED | default 0 |
| total_revenue | DECIMAL(12,2) | default 0.00 |
| generated_at | TIMESTAMP | |

Indexes: `UNIQUE(branch_id, summary_date)`

#### audit_logs
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| user_id | BIGINT UNSIGNED | FK → users.id, nullable |
| action | VARCHAR(100) | not null (e.g. `order.status_changed`, `user.role_assigned`) |
| auditable_type | VARCHAR(150) | not null |
| auditable_id | BIGINT UNSIGNED | not null |
| old_values | JSON | nullable |
| new_values | JSON | nullable |
| ip_address | VARCHAR(45) | nullable |
| user_agent | VARCHAR(255) | nullable |
| created_at | TIMESTAMP | |

Indexes: `INDEX(auditable_type, auditable_id)`, `INDEX(user_id, created_at)`

### 4.4 Relationship summary

| Parent | Child | Type | On delete |
|---|---|---|---|
| restaurants | branches | 1–many | cascade |
| branches | dining_tables | 1–many | cascade |
| dining_tables | qr_sessions | 1–many | restrict |
| dining_tables | orders | 1–many | restrict |
| qr_sessions | orders | 1–many (nullable FK) | set null |
| menu_categories | menu_items | 1–many | restrict |
| menu_items | order_items | 1–many | restrict |
| menu_items | menu_item_addons | 1–many | cascade |
| orders | order_items | 1–many | cascade |
| orders | order_status_histories | 1–many | cascade |
| orders | payments | 1–many | restrict |
| users | orders (as waiter) | 1–many (nullable) | set null |
| users ↔ roles / permissions | many–many | Spatie pivot tables | — |

---

## 5. Module Implementation Plan

### 5.1 Auth Module

**Responsibility:** staff identity, roles, permissions, session/password management. Customers are intentionally excluded (see §4.3 `users`).

- **Backend:** Laravel Fortify actions (`CreateNewUser`, `ResetUserPassword`, `UpdateUserPassword`) wired through `AuthServiceProvider`, but all Fortify views replaced with Bootstrap 5 Blade under `resources/views/auth/`.
- **Models:** `User` (in `Shared/Models`, since Orders/Restaurant/Kitchen all reference it) with `HasRoles` (Spatie) trait.
- **Repository:** `UserRepositoryInterface` → `EloquentUserRepository` (lookup by email, restaurant-scoped listing).
- **Actions:** `RegisterStaffAction` (admin creates a staff account + assigns role), `DeactivateUserAction`, `AssignRoleAction`.
- **Policies:** `UserPolicy` — only `admin`/`super_admin` may manage users; nobody may elevate themselves above their own role.
- **Roles & permissions seed (`RolePermissionSeeder`):**

| Role | Representative permissions |
|---|---|
| `super_admin` | `*` (all) |
| `admin` | manage-users, manage-roles, manage-restaurant, manage-branches, manage-tables, manage-menu, view-reports, manage-settings |
| `manager` | manage-menu, view-reports, manage-tables, view-orders |
| `cashier` | view-orders, record-payment, view-invoice |
| `waiter` | view-orders, update-order-status, view-tables |
| `kitchen_staff` | view-orders, update-order-status (kitchen-scoped) |

- **Events:** `StaffAccountCreated`, `UserRoleChanged` → audit log listener.

### 5.2 Restaurant Module

**Responsibility:** restaurant profile, branches, tables, QR issuance.

- **Models:** `Restaurant`, `Branch`, `DiningTable`.
- **Actions:** `CreateBranchAction`, `CreateTableAction` (generates `qr_token` via `Str::random(48)` + persists), `RegenerateTableQrAction` (admin-only escape hatch if a printed QR is lost/compromised — this is the *only* legitimate way `qr_token` changes), `DeactivateTableAction`.
- **Service:** `QrCodeGeneratorService` — wraps a QR image library (e.g. `simplesoftwareio/simple-qrcode`) to render `qr_token` into a scannable PNG/SVG pointing at `https://{domain}/qr/{qr_token}`.
- **Repository:** `BranchRepositoryInterface`, `TableRepositoryInterface`.
- **Policies:** `BranchPolicy`, `TablePolicy` — admin/manager only.

### 5.3 Menu Module

**Responsibility:** categories, items, pricing, availability, images, translations.

- **Models:** `MenuCategory`, `MenuItem` (both use `HasTranslations` from spatie/laravel-translatable on `name`/`description`), `MenuItemAddon`.
- **Actions:** `CreateMenuCategoryAction`, `CreateMenuItemAction`, `UpdateMenuItemAction`, `ToggleItemAvailabilityAction`, `ReorderCategoriesAction`.
- **Services:** `MenuAvailabilityService` (single source of truth for "can this item be ordered right now"), `MenuImageService` (delegates to `Shared/Services/MediaStorageService` — validated upload, resized, stored).
- **Repository:** `MenuCategoryRepositoryInterface`, `MenuItemRepositoryInterface` (with a `activeForRestaurant()` scope method used by both the public customer menu and manager screens).
- **Public read path:** `PublicMenuController` serves the QR-scanned customer menu — locale-aware via `app()->getLocale()` resolved from the session or `?lang=` query param, cached briefly per restaurant (see §13 for cache invalidation on item changes via `MenuItemAvailabilityChanged`).
- **Events:** `MenuItemAvailabilityChanged` (invalidates cache, optionally flags active orders/kitchen board).

### 5.4 QR Session Module

**Responsibility:** turn a permanent table QR scan into a secure, temporary, single-table customer session.

**Flow:**
1. Customer scans the printed QR → GET `/qr/{qr_token}`.
2. `QrScanController` calls `StartQrSessionAction`, which:
   - Resolves the `DiningTable` by `qr_token` (404 if unknown/inactive).
   - Checks for an existing **active, non-expired** `qr_sessions` row for that table; reuses it if the same client (session token cookie already present and valid) to avoid spawning duplicate sessions for the same visit.
   - Otherwise creates a new `qr_sessions` row: random `session_token` (`Str::random(64)`, stored **hashed** in DB, raw value set in an `HttpOnly`, `Secure`, `SameSite=Lax` cookie), `expires_at = now()->addMinutes(config('rms.qr_session_ttl_minutes'))` (default 180).
3. Every subsequent customer-facing request passes through `EnsureValidQrSession` middleware, which:
   - Reads the cookie, hashes it, looks up the matching **active** `qr_sessions` row scoped to the URL's table.
   - Rejects (redirect to a friendly "session expired, please rescan" page) if missing/expired/mismatched table — this, combined with the token being unguessable and hashed at rest, is the **replay-attack prevention** mechanism: an old or copied token cannot be reused after expiry or closure, and a token issued for Table 4 cannot be replayed against Table 7.
4. On successful payment (`PaymentCompleted` event), a listener calls `CloseQrSessionAction`, setting `status = closed`, `closed_at = now()`. Closed sessions can never transition back to active — a fresh scan issues a brand-new session/token.
5. `ExpireStaleQrSessionsJob` (scheduled every 5 minutes) sweeps `active` sessions past `expires_at` to `expired`, and — if their table has no `pending/accepted/preparing/ready` orders — flips the `dining_tables.status` back to `available`.

- **State machine:** `QrSessionStateMachine` — legal transitions `active → expired`, `active → closed`, all others rejected via `InvalidStateTransitionException`.
- **Rate limiting:** the scan endpoint is throttled per IP (`throttle:qr-scan`, e.g. 30/min) to blunt automated probing of `qr_token` values, on top of tokens being long and random.

### 5.5 Order Module

**Responsibility:** cart → order placement → lifecycle management.

- **Models:** `Order`, `OrderItem`, `OrderStatusHistory`. `OrderStatus` is a PHP 8.1+ backed enum (`Pending`, `Accepted`, `Preparing`, `Ready`, `Served`, `Completed`, `Cancelled`).
- **State machine (`OrderStateMachine`):**

```
pending    → accepted, cancelled
accepted   → preparing, cancelled
preparing  → ready
ready      → served
served     → completed
completed  → (terminal)
cancelled  → (terminal)
```
  Any transition not in this table throws `InvalidStateTransitionException`, caught by the controller and surfaced as a 422/flash error. `cancelled` is only reachable from `pending`/`accepted` (once food prep starts, cancellation requires manager override — a separate permission-gated `ForceCancelOrderAction`).

- **Actions:** `PlaceOrderAction` (validates QR session is active + table matches, snapshots menu item prices/names into `OrderItemDTO`s, computes totals via `OrderPricingService`, persists Order+Items in a DB transaction, dispatches `OrderPlaced`), `AddItemsToOrderAction` (only while status is `pending`/`accepted`), `TransitionOrderStatusAction` (delegates to `OrderStateMachine`, persists, dispatches `OrderStatusChanged`), `CancelOrderAction`.
- **Service:** `OrderPricingService` — single place computing `subtotal`, `tax_amount` (restaurant's `tax_rate`), `service_charge_amount`, `discount_amount`, `total_amount`. No pricing math anywhere else in the codebase.
- **Events → Listeners:** `OrderPlaced` → `NotifyKitchenListener` (no-op/log in V1 polling model, ready for Reverb broadcast later), `RecordOrderHistoryListener`. `OrderStatusChanged` → `RecordOrderHistoryListener`, `AuditLogListener`.
- **Concurrency guard:** `PlaceOrderAction` and `TransitionOrderStatusAction` wrap their writes in `DB::transaction()` with `lockForUpdate()` on the `Order` row to prevent two near-simultaneous status changes (e.g., waiter and kitchen both progressing the same order) from producing an inconsistent state.

### 5.6 Kitchen Module

**Responsibility:** consume pending/accepted orders, progress preparation.

- **Controller:** `KitchenBoardController@index` — polling endpoint (JSON) returning orders with status in `accepted/preparing/ready`, grouped by table, refreshed client-side every ~5s via `fetch()`.
- **Actions:** `AcceptOrderAction`, `MarkOrderPreparingAction`, `MarkItemReadyAction` (updates `order_items.item_status`; when all items are `ready`, auto-triggers `TransitionOrderStatusAction` to move the parent Order to `ready`).
- **Service:** `KitchenQueueService` — orders the board by oldest-first, flags orders approaching/exceeding their expected prep time (`SUM(item.preparation_time_minutes)` heuristic) for visual urgency cues.
- **Policy:** kitchen role can only transition orders through kitchen-legal states (`accepted→preparing→ready`), never `served/completed/cancelled`.

### 5.7 Payment Module

**Responsibility:** capture payment against a completed/ready order, keep the door open for real gateways.

- **Contract:** `PaymentGatewayInterface { charge(PaymentDTO $dto): PaymentResultDTO; refund(Payment $payment): PaymentResultDTO; }`
- **V1 implementations:** `CashPaymentGateway` (marks `completed` immediately, no external call), `ManualCardPaymentGateway` (cashier manually confirms card terminal success, marks `completed`, stores an optional reference note).
- **Future implementations (stubbed, not wired into UI yet):** `StripePaymentGateway`, `PayPalPaymentGateway` — same interface, real API calls, populate `payment_gateway_logs`.
- **Factory:** `PaymentGatewayFactory::make(PaymentMethod $method): PaymentGatewayInterface` — resolves from the container via a `match` expression bound in `PaymentServiceProvider`; adding a gateway means adding one `match` arm plus the class, nothing else changes.
- **Action/Service:** `RecordPaymentAction` → `PaymentService::process()` picks the gateway via the Factory, records the `Payment` row, and on success dispatches `PaymentCompleted` (→ closes QR session, moves Order to `completed` if not already, generates invoice data).
- **Controller:** `CashierPaymentController` (cashier workflow), `InvoiceController` (renders/prints a Blade invoice view for the completed order).

### 5.8 Reporting Module

**Responsibility:** manager-facing sales/operations insight.

- **Services:** `SalesReportService` (revenue by day/week/month, filterable by branch), `PopularItemsService` (top items by quantity/revenue over a period), `DashboardMetricsService` (today's order count, average prep time, table turnover — computed live for small volumes, backed by `daily_sales_summaries` for historical ranges to avoid scanning full order history repeatedly).
- **Job:** `GenerateDailySalesSummaryJob` — scheduled nightly, aggregates the day's completed orders into `daily_sales_summaries`.
- **Controllers:** `DashboardController` (manager landing page), `SalesReportController` (filterable report + CSV export).

---

## 6. Development Phases

| Phase | Goal | Key deliverables | Exit criteria |
|---|---|---|---|
| **0. Foundations** | Environment + skeleton architecture in place | Composer packages installed; `Domains`/`Shared` folder scaffolding; `DomainServiceProvider`; base `AbstractStateMachine`, `BaseDTO`, `RepositoryInterface`; `config/rms.php` | `php artisan serve` boots cleanly; empty domain provider registered without errors |
| **1. Auth & RBAC** | Staff can log in; roles/permissions enforced | Fortify wiring, Bootstrap login/register/reset views, `User` model + migration, Spatie roles/permissions migration + seeder | Staff of every seeded role can log in; unauthorized role redirected/403 on a protected test route |
| **2. Restaurant/Branch/Table** | Admin can configure the physical restaurant | `restaurants`/`branches`/`dining_tables` migrations, CRUD screens, QR image generation | Admin creates a branch + table and downloads a working QR image |
| **3. Menu Management** | Admin/manager can build a bilingual menu | `menu_categories`/`menu_items`/`menu_item_addons` migrations, CRUD screens, image upload, EN/AR fields | Item created in EN+AR renders correctly on both locales of the (stubbed) public menu |
| **4. QR Session** | Scanning a table QR opens a secure temp session | `qr_sessions` migration, `StartQrSessionAction`, `EnsureValidQrSession` middleware, expiry job | Scanning issues a session cookie; session blocks access after manual expiry/closure in tests |
| **5. Customer Ordering** | Customer can browse menu and place an order | Public menu view, cart (client-side JS state), `PlaceOrderAction`, order confirmation + tracking page | End-to-end: scan → browse → order → see status update via polling |
| **6. Kitchen Board** | Kitchen can see and progress orders | Kitchen board view + polling JSON endpoint, kitchen Actions/Policy | Kitchen role can move an order pending→accepted→preparing→ready; other roles cannot |
| **7. Waiter Workflow** | Waiter can view tables, serve orders, place orders manually | Waiter tables dashboard, `AddItemsToOrderAction` (staff path), serve transition | Waiter marks a `ready` order `served`; can place an order without a QR session |
| **8. Payment (Cashier)** | Cashier can close out an order | `payments` migration, `PaymentGatewayInterface` + Cash/ManualCard gateways, cashier UI, invoice view | Recording a cash payment marks order `completed`, closes QR session, invoice renders |
| **9. Reporting/Manager Dashboard** | Manager sees sales insight | Reporting services, dashboard + sales report views, nightly summary job | Dashboard shows live today metrics + historical report with date range filter |
| **10. Admin Panel & Settings** | Admin manages users/roles/restaurant settings | User management screens, role assignment UI, restaurant settings form | Admin can create a user, assign a role, edit tax/service-charge rates |
| **11. Security Hardening & Full Test Pass** | Close gaps, reach coverage targets | Rate limiting, CSP headers, audit logging wired everywhere, full Pest suite green | All items in §10 verified; coverage targets in §9 met |
| **12. Deployment** | Production-ready release | Nginx/PHP-FPM config, Supervisor config, backup cron, `.env.production` template | Staging deploy succeeds via the documented pipeline; smoke test passes |
| **13. Future-proofing stubs** | Non-blocking groundwork for roadmap items | Stripe/PayPal gateway stub classes (untested/unwired), `filesystems.php` S3 disk config (unused), broadcasting config placeholder | Stubs exist, compile, are excluded from routing — zero behavioral change to V1 |

---

## 7. Task Breakdown

> Checklist format. The AI Developer Agent should complete each phase's tasks top-to-bottom; nothing in a later phase should be started before its phase's prerequisites (see §8) are done.

### Phase 0 — Foundations
- [ ] Run `composer require spatie/laravel-permission spatie/laravel-translatable laravel/fortify simplesoftwareio/simple-qrcode`
- [ ] Publish and run Spatie permission migration; publish Fortify config
- [ ] Create `app/Domains` and `app/Shared` directory trees per §3
- [ ] Create `Shared/Support/AbstractStateMachine.php`, `Shared/Contracts/StateMachineInterface.php`
- [ ] Create `Shared/DTOs/BaseDTO.php` (readonly properties, `toArray()`/`fromArray()`)
- [ ] Create `Shared/Contracts/RepositoryInterface.php` (base CRUD contract)
- [ ] Create `app/Providers/DomainServiceProvider.php`; register it in `bootstrap/providers.php`
- [ ] Create `config/rms.php` with `qr_session_ttl_minutes`, `order_number_prefix`, `default_tax_rate`, `default_service_charge_rate`
- [ ] Set up `routes/domains/*.php` stub files, each `require`d from `routes/web.php`
- [ ] Configure `.env.example` with DB, queue=database, session=database, cache=database
- [ ] Install Bootstrap 5 (npm) into `resources/js`/`resources/css`, wire base `layouts/app.blade.php`

### Phase 1 — Auth & RBAC
- [ ] Migration: `users` table extensions (`restaurant_id`, `branch_id`, `locale`, `is_active`, `last_login_at`, soft deletes)
- [ ] Move/relocate `User` model to `app/Shared/Models/User.php`, add `HasRoles`, `SoftDeletes`
- [ ] Wire Fortify actions in `Domains/Auth/Providers/AuthServiceProvider.php`
- [ ] Build Bootstrap 5 views: login, register (staff-only, admin-invoked), forgot/reset password
- [ ] `RolePermissionSeeder`: create 6 roles + full permission list per §5.1 table
- [ ] `UserRepositoryInterface` + `EloquentUserRepository`, bind in provider
- [ ] `RegisterStaffAction`, `AssignRoleAction`, `DeactivateUserAction`
- [ ] `UserPolicy` (manage-users gate, self-elevation guard)
- [ ] Feature tests: login success/failure, throttling, role-gated route access matrix

### Phase 2 — Restaurant/Branch/Table
- [ ] Migrations: `restaurants`, `branches`, `dining_tables`
- [ ] Models + relationships (`Restaurant hasMany Branch hasMany DiningTable`)
- [ ] `BranchRepositoryInterface`/impl, `TableRepositoryInterface`/impl
- [ ] `CreateBranchAction`, `CreateTableAction` (generates `qr_token`), `RegenerateTableQrAction`, `DeactivateTableAction`
- [ ] `QrCodeGeneratorService` (renders PNG/SVG from `qr_token` URL)
- [ ] CRUD Blade screens (admin/manager) with Bootstrap 5 tables/forms
- [ ] `BranchPolicy`, `TablePolicy`
- [ ] Feature tests: table creation issues unique `qr_token`; QR image downloadable

### Phase 3 — Menu
- [ ] Migrations: `menu_categories`, `menu_items`, `menu_item_addons`
- [ ] Models with `HasTranslations` (`name`, `description` translatable arrays)
- [ ] `MenuCategoryRepositoryInterface`/impl, `MenuItemRepositoryInterface`/impl
- [ ] `CreateMenuCategoryAction`, `CreateMenuItemAction`, `UpdateMenuItemAction`, `ToggleItemAvailabilityAction`, `ReorderCategoriesAction`
- [ ] `MenuImageService` using `Shared/Services/MediaStorageService`
- [ ] `MenuAvailabilityService`
- [ ] Admin/manager CRUD views with EN/AR tabbed inputs
- [ ] Locale switcher component (`resources/views/components/language-switcher.blade.php`)
- [ ] Feature tests: item created with both locales retrievable in each locale; unavailable item excluded from public listing

### Phase 4 — QR Session
- [ ] Migration: `qr_sessions`
- [ ] Model `QrSession`
- [ ] `QrSessionRepositoryInterface`/impl
- [ ] `QrSessionStateMachine` (`active→expired`, `active→closed`)
- [ ] `StartQrSessionAction`, `ValidateQrSessionAction`, `CloseQrSessionAction`
- [ ] `EnsureValidQrSession` middleware; register as route middleware alias `qr.session`
- [ ] `QrScanController@show` (`GET /qr/{qr_token}`), throttled (`throttle:qr-scan`)
- [ ] `ExpireStaleQrSessionsJob`, scheduled every 5 minutes in `routes/console.php`
- [ ] Feature tests: valid scan issues cookie + row; expired/closed session blocked; cross-table token rejected; scan endpoint respects rate limit

### Phase 5 — Customer Ordering
- [ ] `PublicMenuController` (locale-aware, QR-session-gated)
- [ ] Customer Blade views: menu listing, item detail modal/page, cart (Vanilla JS, in-memory + `sessionStorage` for the browser tab only — **not** used as a security boundary, purely UX convenience), checkout/confirm
- [ ] Migrations: `orders`, `order_items`, `order_status_histories`
- [ ] `OrderStatus` enum, `OrderStateMachine`
- [ ] `OrderPricingService`
- [ ] `PlaceOrderAction` (DB transaction, price/name snapshotting, order number generation via `Shared/Helpers/OrderNumberGenerator`)
- [ ] `OrderRepositoryInterface`/impl
- [ ] `OrderTrackingController` — polling JSON endpoint + Blade page showing live status
- [ ] Events: `OrderPlaced`, `OrderStatusChanged`; Listener `RecordOrderHistoryListener`
- [ ] Feature tests: full place-order flow; cannot order without valid QR session; totals match `OrderPricingService` output

### Phase 6 — Kitchen
- [ ] `KitchenBoardController@index` (JSON polling) + Blade board view
- [ ] `AcceptOrderAction`, `MarkOrderPreparingAction`, `MarkItemReadyAction`
- [ ] `KitchenQueueService` (ordering + urgency flags)
- [ ] Kitchen role Policy restricting legal transitions
- [ ] Feature tests: kitchen role can progress `pending→ready`; cannot mark `served`/`completed`; cannot access unrelated branch's orders

### Phase 7 — Waiter
- [ ] Waiter tables dashboard (table status grid)
- [ ] `AddItemsToOrderAction` staff path (waiter places/edits order without QR session)
- [ ] Serve transition UI (`ready→served`)
- [ ] Feature tests: waiter workflow end-to-end

### Phase 8 — Payment
- [ ] Migrations: `payments`, `payment_gateway_logs`
- [ ] `PaymentGatewayInterface`, `PaymentDTO`, `PaymentResultDTO`
- [ ] `CashPaymentGateway`, `ManualCardPaymentGateway`
- [ ] `PaymentGatewayFactory`, bound in `Domains/Payment/Providers/PaymentServiceProvider`
- [ ] `RecordPaymentAction` → `PaymentService`
- [ ] `PaymentCompleted` event → listeners: close QR session, finalize Order status, generate invoice snapshot
- [ ] `CashierPaymentController`, `InvoiceController` (printable Blade invoice)
- [ ] Feature tests: cash payment completes order + closes session; cannot pay twice; cannot pay an order from another branch

### Phase 9 — Reporting
- [ ] Migration: `daily_sales_summaries`
- [ ] `SalesReportService`, `PopularItemsService`, `DashboardMetricsService`
- [ ] `GenerateDailySalesSummaryJob`, scheduled nightly
- [ ] `DashboardController`, `SalesReportController` (+ CSV export)
- [ ] Manager Blade views (charts via a lightweight JS chart lib, e.g. Chart.js CDN)
- [ ] Feature tests: report totals reconcile against raw `orders`/`payments` data for a seeded date range

### Phase 10 — Admin Panel
- [ ] User management screens (list/create/edit/deactivate, role assignment)
- [ ] Restaurant settings form (tax rate, service charge, locales, currency)
- [ ] Audit log viewer (read-only, admin-only)
- [ ] Feature tests: admin-only route protection re-verified end-to-end

### Phase 11 — Security Hardening & Full Test Pass
- [ ] Apply every control in §10 not yet covered by an earlier phase (CSP header middleware, mass-assignment audit, upload hardening pass)
- [ ] `AuditLogService` + `Observer`/listener wiring across Orders, Payments, Users, Roles
- [ ] Run and fix Larastan/PHPStan, Laravel Pint
- [ ] Full Pest run; confirm coverage targets (§9)

### Phase 12 — Deployment
- [ ] Nginx server block, PHP-FPM pool file
- [ ] Supervisor config for `queue:work`
- [ ] Cron entry for `schedule:run`
- [ ] `.env.production` template, secrets checklist
- [ ] Backup script/package configured (`spatie/laravel-backup`)
- [ ] Staging deploy + smoke test

### Phase 13 — Future-proofing stubs
- [ ] `StripePaymentGateway`, `PayPalPaymentGateway` stub classes (interface-complete, not wired to any route)
- [ ] `config/filesystems.php` S3 disk entry (unused unless env vars set)
- [ ] `config/broadcasting.php` Reverb entry (commented/inactive)
- [ ] `docs/roadmap.md` linking to §13 of this plan

---

## 8. Dependency Order

```
Phase 0  Foundations
   │
   ▼
Phase 1  Auth & RBAC  ───────────────────────────────┐
   │                                                  │ (every later phase's
   ▼                                                  │  Policies depend on
Phase 2  Restaurant/Branch/Table                      │  roles existing)
   │                                                  │
   ▼                                                  │
Phase 3  Menu  (needs Restaurant for restaurant_id)   │
   │                                                  │
   ▼                                                  │
Phase 4  QR Session  (needs DiningTable)               │
   │                                                  │
   ▼                                                  │
Phase 5  Customer Ordering (needs Menu + QRSession)    │
   │                                                  │
   ├──────────────┬───────────────┐                   │
   ▼              ▼               ▼                   │
Phase 6        Phase 7         Phase 8                │
Kitchen        Waiter          Payment                │
(needs Orders) (needs Orders)  (needs Orders)◄─────────┘
   │              │               │
   └──────┬───────┴───────┬───────┘
          ▼               ▼
     Phase 9 Reporting   Phase 10 Admin Panel
     (needs Orders+Payment+Menu)  (needs Auth; can start alongside 6–9)
          │               │
          └───────┬───────┘
                  ▼
          Phase 11 Security Hardening & Full Test Pass
                  │
                  ▼
          Phase 12 Deployment
                  │
                  ▼
          Phase 13 Future-proofing stubs
```

**Rules of thumb:**
- Nothing scoped to a restaurant/branch/table can be built before Phase 2's tables exist.
- Nothing that checks a role/permission can be meaningfully tested before Phase 1's seeder runs.
- Phases 6, 7, 8 are mutually independent and **can be parallelized** by separate agents/engineers once Phase 5 is merged, since they only read/write `Order`/`OrderItem` through the already-defined repository interfaces.
- Phase 10 (Admin Panel) only hard-depends on Phase 1; it can be built in parallel with Phases 2–9, but is sequenced last here because its screens surface data from every other module (nicer to build once those models are stable).
- Phase 11 must be the last functional phase — it re-verifies every policy/gate created in Phases 1–10 in one consolidated pass.

---

## 9. Testing Strategy

### 9.1 Tooling

- **Pest** (built on PHPUnit) for all Unit and Feature tests.
- **Larastan/PHPStan** (level 5+) for static analysis, run in CI.
- **Laravel Pint** for style, run in CI.
- Test database: SQLite in-memory for Unit tests (fast), MySQL service container for Feature tests that rely on MySQL-specific behavior (JSON columns, enums).

### 9.2 Unit tests (no HTTP, no DB where avoidable — mock repositories)

| Target | Example cases |
|---|---|
| `OrderStateMachine` | every legal transition succeeds; every illegal transition throws `InvalidStateTransitionException` |
| `QrSessionStateMachine` | `active→expired`, `active→closed` succeed; `expired→active` throws |
| `OrderPricingService` | subtotal/tax/service-charge/total math for single item, multiple items, with discount, with add-ons |
| `PaymentGatewayFactory` | resolves the correct gateway class per `PaymentMethod`; throws on unsupported method |
| `MenuAvailabilityService` | correctly excludes inactive/unavailable items |
| DTOs | `fromArray()`/`toArray()` round-trip correctly; reject malformed input |
| `OrderNumberGenerator` | produces unique, correctly formatted sequential numbers |

### 9.3 Feature tests (full HTTP stack)

| Area | Example cases |
|---|---|
| Authentication | login success/failure, lockout after N attempts (throttle), password reset flow, logout |
| RBAC / Authorization | matrix test — for every (role × protected route) pair, assert 200/302 for allowed roles and 403 for all others (drive this from a data table, not hand-written per-route tests, to keep it maintainable as routes grow) |
| QR Session | valid scan → session cookie issued; expired session blocked; closed session blocked; token for Table A rejected on Table B's routes; rate limit triggers on rapid repeated scans |
| Ordering flow | scan → browse menu (both locales) → place order → totals correct → status transitions visible via tracking endpoint |
| Kitchen | kitchen role can progress an order through its legal states only |
| Waiter | manual order placement without QR session; serve transition |
| Payments | cash payment completes order + closes QR session; cannot double-pay a completed order; payment scoped to the paying user's restaurant/branch |
| Reporting | seeded historical orders reconcile against `SalesReportService` output; date-range filtering correctness |
| Localization | switching locale changes rendered menu item names/descriptions without changing underlying data |

### 9.4 Coverage goals

| Layer | Target |
|---|---|
| Services & Actions (business logic) | ≥ 85% |
| State machines (Order, QrSession) | 100% of transition matrix |
| Repositories | ≥ 70% (thin, but still verify query scoping) |
| Controllers | covered indirectly via Feature tests, not unit-tested directly |
| Overall project | ≥ 75% |

### 9.5 Testing order (mirrors §8 dependency order)

1. Write/擴 unit tests for a module's state machine and services **as that module's Phase is built**, not after.
2. Write feature tests for a module's HTTP endpoints at the end of that module's Phase, before moving to the next Phase.
3. After Phase 11, run the **entire suite** as a regression gate before Phase 12 deployment.
4. From Phase 12 onward, CI runs the full suite on every push; no merge to `main` without a green run.

---

## 10. Security Plan

| Concern | Implementation |
|---|---|
| **Authentication** | Laravel Fortify; passwords hashed with `bcrypt` (Laravel default); login throttled via `throttle:login` (e.g. 5/min per IP+email pair using `RateLimiter::for('login', ...)`) |
| **Authorization** | Every domain action gated by a **Policy**, backed by Spatie permissions; Blade `@can`/`@cannot` directives hide unauthorized UI; server-side checks are the source of truth, never trust hidden UI alone |
| **RBAC** | 6 seeded roles (§5.1); permissions checked at the Action layer, not just the route, so direct Action reuse (e.g. from a Job or Console command) stays safe |
| **CSRF** | Laravel's default `VerifyCsrfToken` middleware stays enabled globally; all Blade forms use `@csrf`; polling `fetch()` calls include the token via a meta tag (`<meta name="csrf-token">`) read into the `X-CSRF-TOKEN` header |
| **XSS** | Blade's `{{ }}` auto-escaping used everywhere; `{!! !!}` banned outside a single reviewed rich-text rendering helper (none planned for V1); `Content-Security-Policy` header added via custom middleware (`script-src 'self'`, no inline scripts) |
| **SQL Injection** | Eloquent/Query Builder only; no raw `DB::raw()`/string-concatenated queries — if raw SQL is ever unavoidable, parameter binding is mandatory and reviewed |
| **Rate limiting** | Named limiters: `login` (5/min), `qr-scan` (30/min per IP), `place-order` (10/min per QR session), `api-polling` endpoints capped sensibly to avoid board/board abuse |
| **Secure QR sessions** | Long random `session_token` (64+ chars), stored **hashed** server-side, delivered via `HttpOnly`+`Secure`+`SameSite=Lax` cookie; strict `expires_at`; single legal path to closure (payment or expiry); table-token mismatch rejected — see §5.4 |
| **Token expiration** | `qr_sessions.expires_at` enforced on every gated request, not just at issuance; scheduled sweep job as a backstop |
| **Password security** | Fortify's `Password::defaults()` rule set — minimum length 10, mixed case, numbers, not compromised (`Password::min(10)->mixedCase()->numbers()->uncompromised()`) |
| **Audit logging** | `AuditLogService` + Event Listeners on sensitive domain events (`UserRoleChanged`, `OrderStatusChanged`, `PaymentCompleted`, `TableQrRegenerated`) writing to `audit_logs` with actor, before/after values, IP, UA |
| **Input validation** | Every mutating endpoint backed by a dedicated Form Request class; DTOs re-validate shape at the Action boundary as a second line of defense |
| **Mass assignment protection** | Every model declares an explicit `$fillable` allow-list; `$guarded = []` is banned by convention (enforced via a PHPStan/custom rule or code review checklist) |
| **Secure file uploads** | `MediaStorageService` enforces MIME allow-list (`image/jpeg`,`image/png`,`image/webp`), max size, re-encodes via Intervention Image (strips EXIF/embedded scripts), stores under a UUID filename outside of any executable path, served only through the `storage` symlink |
| **Transport security** | HTTPS enforced in production (`URL::forceScheme('https')` when `APP_ENV=production`); HSTS header |
| **Session fixation** | Staff sessions regenerated on login (`Session::regenerate()`, Fortify default); QR sessions are a distinct, separate mechanism from Laravel's staff session and never share a cookie name |

---

## 11. Deployment Plan

### 11.1 Environment configuration

- `.env` per environment (local/staging/production), never committed; production secrets injected via the host's secret manager or CI/CD variables.
- Required production env keys: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DB_*`, `QUEUE_CONNECTION=database` (or `redis` once scaled), `SESSION_DRIVER=database`, `CACHE_STORE=database`, `FILESYSTEM_DISK=public` (→ `s3` later), `MAIL_*`.

### 11.2 Web server (Nginx, example server block)

```nginx
server {
    listen 443 ssl http2;
    server_name rms.example.com;
    root /var/www/rms/public;

    ssl_certificate     /etc/ssl/certs/rms.crt;
    ssl_certificate_key /etc/ssl/private/rms.key;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 11.3 PHP-FPM

- Dedicated pool per app (`www.conf` clone), `pm = dynamic`, tune `pm.max_children` to available RAM (rough guideline: `(RAM - overhead) / avg_process_size`).
- `opcache.enable=1`, `opcache.validate_timestamps=0` in production (requires a cache-clear step in the deploy pipeline: `php artisan optimize` after each deploy).

### 11.4 Queue workers

- `supervisor` config:

```ini
[program:rms-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/rms/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=2
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/rms/queue-worker.log
```

### 11.5 Scheduler

- One cron entry on the host: `* * * * * php /var/www/rms/artisan schedule:run >> /dev/null 2>&1`
- Drives `ExpireStaleQrSessionsJob` (every 5 min) and `GenerateDailySalesSummaryJob` (nightly).

### 11.6 Storage

- `php artisan storage:link` on every deploy (idempotent).
- Uploaded media under `storage/app/public/...`, served via the `public/storage` symlink.
- Filesystem permissions: `storage/` and `bootstrap/cache/` writable by the web server user only (`www-data:www-data`, `775`).

### 11.7 Database migration strategy

- Deploy pipeline runs `php artisan migrate --force` **before** swapping traffic to the new release (or, for zero-downtime setups, only additive/backward-compatible migrations are deployed with app code; destructive migrations — column drops/renames — ship in a **follow-up** release after the old code path is fully retired).
- Every migration is reviewed for reversibility (`down()` implemented) even though rollbacks are a last resort in production.

### 11.8 Backup strategy

- `spatie/laravel-backup` package: nightly DB dump + `storage/app/public` archive, shipped to off-site storage (S3 bucket or equivalent), 30-day rolling retention, weekly restore-drill on staging to validate backup integrity.

### 11.9 Docker (optional, recommended for staging parity)

- `docker-compose.yml` services: `app` (PHP-FPM, built from a project `Dockerfile`), `nginx`, `mysql`, `redis` (future queue/cache upgrade path), `queue-worker` (same image as `app`, different `CMD`), `scheduler` (same image, cron entrypoint).
- Keeps local/staging/production topology identical, reducing "works on my machine" drift.

### 11.10 Go-live checklist

- [ ] `APP_DEBUG=false`, `APP_ENV=production` confirmed
- [ ] HTTPS certificate valid, HSTS enabled
- [ ] `php artisan config:cache route:cache view:cache` run post-deploy
- [ ] Queue worker(s) running under Supervisor, verified via a test job
- [ ] Scheduler cron confirmed firing (`schedule:list` reviewed)
- [ ] Backup job confirmed running + a manual restore-drill passed
- [ ] Rate limiters verified active (login, qr-scan, place-order)
- [ ] Smoke test: QR scan → order → kitchen board → payment → report, on the actual production domain

---

## 12. Risks and Mitigation

| Risk | Impact | Likelihood | Mitigation |
|---|---|---|---|
| QR token guessed/scraped, fake session started | Medium (no PII exposed, but noise/abuse) | Low–Medium | Long random tokens, `qr-scan` rate limiting, table status monitoring for anomalies |
| Two staff members transition the same order simultaneously, causing inconsistent state | Medium | Medium | Row locking (`lockForUpdate`) inside `TransitionOrderStatusAction`, state machine as single gate |
| Kitchen board polling load at peak hours degrades DB performance | Medium | Medium | Index `orders(status, dining_table_id)`; cap polling interval; move to Reverb push (§13) once volume demands it |
| Menu item renamed/deleted after being ordered, breaking historical reports | Low–Medium | Medium | `item_name_snapshot`/`unit_price` stored on `order_items` at order time; menu items soft-deleted, never hard-deleted |
| Translation content missing for a new language rolled out later | Low | Medium | `HasTranslations` gracefully falls back to `default_locale`; add an admin "missing translation" report before adding a 3rd language |
| Payment recorded twice for the same order (double-click, network retry) | Medium–High (financial) | Low–Medium | Idempotency check in `RecordPaymentAction` (reject if order already has a `completed` payment); disable the pay button client-side on submit |
| Scope creep: building true multi-tenancy mid-V1 | High (schedule) | Medium | `restaurant_id` present everywhere from day one, but tenant-isolation middleware explicitly deferred to §13; product owner sign-off required to pull it forward |
| Peak-hour load (lunch/dinner rush) causes slow order placement | Medium | Medium | Load-test the ordering + kitchen-board endpoints before go-live; DB indexes per §4; queue-driven side effects (never block the HTTP response on non-critical work) |
| Data loss from a failed deploy or bad migration | High | Low | `--force` migrations reviewed pre-merge, nightly backups, staged rollout with a rollback runbook |
| Staff role misconfigured (e.g., waiter granted admin) | Medium | Low | RBAC changes routed only through `AssignRoleAction` + `UserPolicy`, all changes audit-logged, periodic role audit report |
| Future vendor lock-in on a payment gateway | Low (mitigated by design) | Low | `PaymentGatewayInterface` Strategy pattern already isolates gateway-specific code |
| Uploaded image contains malicious payload disguised as an image | Medium | Low | Re-encoding via Intervention Image (not just MIME sniffing), UUID filenames, no execute permission on storage path |

---

## 13. Future Scalability Roadmap

1. **True multi-tenancy** — the schema already scopes every table by `restaurant_id`/`branch_id`. Activation work is additive: a `TenantScope` global scope on every domain model, a `ResolveTenant` middleware (subdomain or authenticated-user-based), and — if isolation needs to go further than row-level scoping — evaluation of a package like `stancl/tenancy` for database-per-tenant. No existing migration needs to change.
2. **Real-time push (Laravel Reverb)** — replace the kitchen board's and order-tracking page's polling `fetch()` calls with Echo/Reverb channel subscriptions. Because `OrderPlaced`/`OrderStatusChanged` events already exist (dispatched for the audit/history listeners), enabling broadcasting is a matter of adding `ShouldBroadcast` to those events and swapping the frontend's polling loop for an Echo listener — no Action/Service code changes required.
3. **Live payment gateways** — `StripePaymentGateway`/`PayPalPaymentGateway` are stubbed against `PaymentGatewayInterface` from Phase 13; going live means implementing the real API calls and adding the method to `PaymentGatewayFactory`'s `match` expression. `PaymentService`, Actions, and UI need no changes.
4. **Cloud file storage** — `MediaStorageService` already isolates all upload/read calls from the rest of the app; migrating means changing `FILESYSTEM_DISK` and the `s3` disk credentials in config, no application code changes.
5. **Native mobile / tablet apps** — the domain layer (Actions/Services/DTOs) is transport-agnostic. Adding a Sanctum-protected JSON API surface for a waiter tablet app or customer mobile app reuses the exact same Actions the Blade controllers call today.
6. **POS / inventory integration** — a new `Domains/Inventory` module can subscribe to existing `OrderPlaced`/`OrderStatusChanged` events to decrement stock, without modifying the Orders module.
7. **Customer accounts & loyalty** — currently anonymous QR sessions; a future `Domains/Loyalty` module can optionally link a `qr_sessions` row to an authenticated customer account (new `customers` table, separate from staff `users`) for order history and rewards.
8. **Advanced analytics/BI export** — `daily_sales_summaries` is designed as a pre-aggregated feed that can be piped into an external BI tool or data warehouse without touching transactional tables.
9. **Multi-currency** — `restaurants.currency_code` already exists; full multi-currency support (per-branch currency, FX-aware reporting) is a Reporting-module enhancement, not a schema rework.

---

**End of plan.** Phases 0–13, their tasks, and the dependency graph in §8 are sufficient for an AI Developer Agent to implement the system without further architectural clarification. Any deviation the agent believes necessary during implementation should be logged against the relevant §1.2 assumption rather than decided silently.
