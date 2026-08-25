# RMS Database Schema (from plan §4.3, §4.4)

Source of truth: `.opencode/RMS_Implementation_Plan.md` §4. Generated at Phase 0.
Conventions: all tables have `id` BIGINT UNSIGNED PK auto-increment; `created_at`/`updated_at` (plus `deleted_at` where soft-deletes noted). Monetary columns DECIMAL(10,2). FKs are UNSIGNED BIGINT, `ON DELETE RESTRICT` unless stated. Every tenant-scoped table carries `restaurant_id` (and `branch_id` where relevant). Translatable columns are JSON (`{"en": "...", "ar": "..."}`).

## restaurants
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
| timezone | VARCHAR(50) | default `UTC` (Phase-2R) |
| timestamps | | |

## branches
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id, cascade on delete |
| name | JSON | translatable |
| code | VARCHAR(20) | **not null** (Phase-2R), uppercase, unique per restaurant — `UNIQUE(restaurant_id, code)`; legacy rows backfilled `BRN-{id}` |
| address | VARCHAR(500) | nullable |
| phone | VARCHAR(30) | nullable |
| timezone | VARCHAR(50) | nullable (Phase-2R; `NULL` = inherit `restaurants.timezone`) |
| is_active | BOOLEAN | default true |
| deleted_at | TIMESTAMP | nullable (Phase-2R soft delete, schema-only) |
| timestamps | | |

Indexes: `INDEX(restaurant_id)`, `UNIQUE(restaurant_id, code)`

## dining_tables
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id |
| branch_id | BIGINT UNSIGNED | FK → branches.id, cascade on delete |
| table_number | VARCHAR(20) | not null |
| qr_token | VARCHAR(64) | **unique, not null** — permanent table identifier encoded in the QR image |
| qr_image_path | VARCHAR(255) | nullable (deprecated Phase-2R — dynamic QR renders on demand; never written) |
| seats_count | SMALLINT UNSIGNED | default 4 |
| status | ENUM(`available`,`occupied`,`reserved`,`inactive`) | default `available` |
| status_reason | VARCHAR(255) | nullable (Phase-2R, e.g. "cleaning", "reserved for event") |
| deleted_at | TIMESTAMP | nullable (Phase-2R soft delete, schema-only) |
| timestamps | | |

Indexes: `UNIQUE(qr_token)`, `UNIQUE(branch_id, table_number)`, `INDEX(branch_id, status)`

> `qr_token` generated once at table creation, never rotated in normal operation (QR permanence). What rotates is the `qr_sessions` row created per scan. QR encodes only `qr_token`.

## users
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id, **nullable** (future super-admin) |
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

Plus Spatie's own tables (its migration, not hand-written): `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
**Seeded roles:** `super_admin`, `admin`, `manager`, `cashier`, `waiter`, `kitchen_staff`. Customers are NOT `users` rows — anonymous via `qr_sessions`.

## menu_categories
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

## menu_items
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

## menu_item_addons
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| menu_item_id | BIGINT UNSIGNED | FK → menu_items.id, cascade on delete |
| name | JSON | translatable |
| price | DECIMAL(10,2) | default 0.00 |
| is_active | BOOLEAN | default true |
| timestamps | | |

## qr_sessions
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → restaurants.id, RESTRICT (Phase-4, backfilled from the table) |
| branch_id | BIGINT UNSIGNED | FK → branches.id, RESTRICT (Phase-4, backfilled from the table) |
| dining_table_id | BIGINT UNSIGNED | FK → dining_tables.id |
| session_token | VARCHAR(64) | nullable since Phase-4 (legacy single-token column deprecated by `qr_session_tokens`; unique index dropped) |
| status | ENUM(`active`,`expired`,`closed`) | default `active` |
| party_size | SMALLINT UNSIGNED | nullable |
| ip_address | VARCHAR(45) | nullable |
| user_agent | VARCHAR(255) | nullable |
| expires_at | TIMESTAMP | not null |
| closed_at | TIMESTAMP | nullable |
| last_activity_at | TIMESTAMP | nullable (Phase-4, observability only, throttled write — never used for expiry) |
| closed_by_user_id | BIGINT UNSIGNED | nullable, FK → users.id SET NULL (Phase-4, staff actor on manual closure) |
| timestamps | | |

Indexes (Phase-4 state): `INDEX(dining_table_id, status)`, `INDEX(status, expires_at)`; legacy `UNIQUE(session_token)` removed.

One shared session per table visit: every device that scans joins the same row with its own credential below. Create-or-join is serialized per table via a `DiningTable` row lock inside a transaction.

## qr_session_tokens
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| qr_session_id | BIGINT UNSIGNED | FK → qr_sessions.id, cascade on delete |
| token_hash | VARCHAR(64) | **unique, not null** — SHA-256 hex of the device's raw bearer token (raw token lives only in the `rms_qr_session` cookie, HttpOnly/SameSite=Lax/Secure-in-prod) |
| created_at | TIMESTAMP | not null (no `updated_at` — rows are immutable) |

Index: `UNIQUE(token_hash)` — this is the lookup key for every authenticated customer request.

## orders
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

## order_items
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, **cascade** on delete |
| menu_item_id | BIGINT UNSIGNED | FK → menu_items.id, **restrict** on delete |
| item_name_snapshot | JSON | copy of translatable name at order time (protects history) |
| unit_price | DECIMAL(10,2) | not null (price snapshot) |
| quantity | SMALLINT UNSIGNED | not null, default 1 |
| addons_snapshot | JSON | nullable — selected add-ons with their price at order time |
| line_subtotal | DECIMAL(10,2) | not null |
| item_status | ENUM(`pending`,`preparing`,`ready`,`served`) | default `pending` — kitchen progresses items independently within one order |
| notes | VARCHAR(255) | nullable |
| timestamps | | |

Indexes: `INDEX(order_id)`, `INDEX(menu_item_id)`

## order_status_histories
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

## payments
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

## payment_gateway_logs
| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| payment_id | BIGINT UNSIGNED | FK → payments.id, cascade on delete |
| gateway | VARCHAR(50) | not null |
| request_payload | JSON | nullable |
| response_payload | JSON | nullable |
| created_at | TIMESTAMP | |

## daily_sales_summaries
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

## audit_logs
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

# Relationship summary (§4.4)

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
