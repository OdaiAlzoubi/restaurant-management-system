# Phase 2 — Restaurant, Branches, Tables & QR Foundation
## Implementation Plan — Restaurant Management System (RMS)

**Stack:** Laravel 12, PHP 8.2+, MySQL 8, Blade, Bootstrap 5, Vanilla JS, Vite, Pest, Laravel Fortify, spatie/laravel-permission, spatie/laravel-translatable, simplesoftwareio/simple-qrcode
**Status:** Planning only — no application code, migrations, models, controllers, Blade files, or tests generated, per instructions.
**Builds on:** the Master RMS Implementation Plan and the Phase 1 — Authentication & RBAC Implementation Plan already delivered. This document treats both as binding prior decisions and integrates with them rather than re-deriving them.

---

## 1. Executive Summary

Phase 2 gives the RMS its physical/business shape: one `Restaurant`, one-or-more `Branch` records under it, and `DiningTable` records under each branch — each carrying a **permanent**, cryptographically-random, publicly-printable QR identity. It wires this new domain into Phase 1's already-seeded RBAC permissions (`view-restaurant`, `manage-restaurant`, `manage-branches`, `view-tables`, `manage-tables`), adds exactly **one** new permission (`regenerate-table-qr`) for a genuinely more sensitive operation, and fulfills a promise Phase 1 made but couldn't complete: it finally attaches the real foreign-key constraints to `users.restaurant_id`/`users.branch_id`, which Phase 1 deliberately left unconstrained pending these tables' existence.

Phase 2 explicitly does **not** build menus, ordering, kitchen, payments, or customer QR sessions. The public `/t/{token}` route it creates resolves a table's permanent identity and shows a controlled placeholder — it is the exact same URL Phase 4 will later extend to start a real customer session, but Phase 2 does not build that session logic. This boundary (permanent identity now vs. temporary session later) is the single most important architectural line in this phase and is enforced throughout.

---

## 2. Current Project Audit

No live repository was available to inspect in this session (consistent with the two prior planning documents). This plan is written against **the Phase 0 foundation as assumed in the Master Plan** and **the Phase 1 design as delivered in the Phase 1 Implementation Plan** — not against verified code. The audit below is the Developer Agent's mandatory first real action, executed for real before any change, per the brief's explicit requirement that the existing codebase is the source of truth.

| Check | Command / inspection | What it confirms for Phase 2 |
|---|---|---|
| Git state | `git status`, `git branch`, `git log -n 5` | No uncommitted work is at risk; recommend a checkpoint commit before starting if anything is pending |
| Dependencies | `composer.json`, `composer.lock`, `package.json`, `package-lock.json` | `laravel/fortify`, `spatie/laravel-permission` present (Phase 1); `simplesoftwareio/simple-qrcode` **not yet** present (Phase 2 adds it) |
| Frontend | `vite.config.js`/`.ts` | Bootstrap 5 still the only UI framework; no Tailwind/Livewire/Vue/React/Inertia crept in |
| Middleware bootstrap | `bootstrap/app.php`, `bootstrap/providers.php` | Phase 1's middleware aliases (`role`, `permission`, `role_or_permission`, `EnsureUserIsActive`) still registered |
| Config | `config/auth.php`, `config/permission.php`, `config/fortify.php`, `config/rms.php` | Confirms Phase 1's guard/feature configuration is intact before Phase 2 extends `config/rms.php` |
| Routes | `routes/web.php`, `routes/domains/auth.php` | Confirms the domain-route-loading convention Phase 2 will follow for `routes/domains/restaurant.php` and `routes/domains/qr.php` |
| Domain scaffolding | `app/Domains/Auth/*`, `app/Domains/DomainServiceProvider.php` (or `app/Providers/DomainServiceProvider.php`), `app/Shared/*` | Confirms where `app/Domains/Restaurant/*` should be placed and how it registers |
| `users` table | `php artisan migrate:status`; inspect the Phase 1 users-extension migration | Confirms `restaurant_id`/`branch_id` exist as **nullable, unconstrained** columns exactly as Phase 1 specified — this is the precondition for Phase 2's T09 (adding the real FK constraint) |
| Spatie data | `Role::all()`, `Permission::all()` (via tinker or a quick seeded check) | Confirms the six roles and the full Phase 1 permission catalog — **including the not-yet-enforced** `view-restaurant`, `manage-restaurant`, `manage-branches`, `view-tables`, `manage-tables` rows — are present, so Phase 2 seeds *additively* rather than recreating them |
| Tests | `tests/`, `tests/Pest.php` | Confirms Pest configuration Phase 2's tests will follow |
| `.env.example` | inspect | Confirms `SESSION_DRIVER=database` etc. still in place |
| `README.md` | inspect | Confirms existing documentation conventions before Phase 2 extends them (§62 of the brief) |

**Rule, unchanged from Phase 1:** anything above that doesn't match this plan's assumptions is a documented deviation (§27), not a silent redesign.

---

## 3. Phase 1 Compatibility Audit

Phase 2 **reuses** the following Phase 1 work without modification:

- Six roles, `Gate::before` super-admin bypass, the entire authentication pipeline (Fortify), `UserPolicy`, `EnsureUserIsActive` middleware, the `permission`/`role` middleware aliases, `RolePermissionSeeder`'s existing rows.
- The **already-seeded** permissions `view-restaurant`, `manage-restaurant`, `manage-branches`, `view-tables`, `manage-tables` — per Phase 1's explicit decision (B8) to seed the full future catalog early and enforce it domain-by-domain. Phase 2 is precisely the domain that begins enforcing these five. **No new permission names are invented for Restaurant/Branch/Table management** — this was already decided in Phase 1.

Phase 2 makes exactly **two** deliberate, justified touches to Phase-1-owned files (not a redesign — both were explicitly anticipated by Phase 1's own plan):

1. **`users` table:** Phase 1 added `restaurant_id`/`branch_id` as nullable columns with **no FK constraint**, explicitly deferring the constraint "to a Phase 2 migration once `restaurants`/`branches` exist" (Phase 1 Plan, §8). Phase 2 now adds that constraint. This is not a deviation — it is Phase 1's own documented plan being completed on schedule.
2. **`StoreStaffRequest`/`UpdateStaffRequest`:** Phase 1's validation for `restaurant_id`/`branch_id` could not include `exists:restaurants,id`/`exists:branches,id` rules because those tables didn't exist yet. Phase 2 adds these two rules now. No other part of these Form Requests changes.

`RolePermissionSeeder` is **extended, not replaced**: one new permission (`regenerate-table-qr`, §14) is added and assigned to `admin` only, reusing the seeder's existing idempotent (`findOrCreate`/`syncPermissions`) pattern exactly as Phase 1 designed it to be extended.

Everything else in Phase 1 — views, routes, Actions, migrations, tests — remains untouched.

---

## 4. Assumptions

| # | Topic | Assumption |
|---|---|---|
| C1 | Session context | No live repo inspected this session; plan is written against the Master Plan's Phase 0 assumptions and the delivered Phase 1 plan, to be reconciled against reality by the Developer Agent's audit (§2) before implementation |
| C2 | Restaurant cardinality in V1 | Exactly one `restaurants` row exists in the running system. The schema supports more (per §7 of the brief), but Phase 2 does not build a "create a new restaurant"/"restaurant list" UI — see §8 for why |
| C3 | `restaurants`/`branches`/`dining_tables` do not yet exist | Confirmed by the audit; if they somehow already exist from an earlier, non-standard setup, the Developer Agent stops and reconciles per §27 rather than dropping/recreating them |
| C4 | `simplesoftwareio/simple-qrcode` not yet installed | To be installed in T05 |
| C5 | Storage abstraction (`MediaStorageService`) exists from Phase 0 | Confirmed relevant to Phase 2 only in that it is **deliberately not used** (§13) — no file is written to disk in this phase |

---

## 5. Architecture Decisions

These are the load-bearing calls this plan makes, each justified in its own section below; listed here as a map of "what was decided, where to find why":

| Decision | Where |
|---|---|
| One `Domains/Restaurant` domain houses `Restaurant`, `Branch`, `DiningTable` together (not three separate domains) | §7 |
| Restaurant/Branch names are plain strings, not `spatie/laravel-translatable` JSON | §8/§9 |
| Restaurant/Branch status: plain boolean `is_active`. Table status: a real `TableStatus` PHP enum (`active`/`inactive`) | §10 |
| `deleted_at` (soft delete) added to `branches`/`dining_tables` now, schema-only — no delete UI/Action built in Phase 2 | §10.4 |
| No soft delete on `restaurants`; no delete path at all for Restaurant in Phase 2 | §8.3 |
| QR token: random opaque string (`Str::random(48)`), stored **plaintext**, indexed unique — not a UUID/ULID/signed/encrypted identifier | §11/§12 |
| QR image: generated **dynamically on every request**, never stored to disk | §13 |
| Public QR route: `/t/{token}`, resolved via explicit lookup, not implicit Eloquent route-model binding | §11 |
| No repositories for Restaurant/Branch/Table — plain Eloquent + local scopes through Actions | §16.4 |
| Exactly one new domain event: `TableQrRegenerated`. No `BranchCreated`/`TableCreated` events | §16.5 |
| Exactly one new permission: `regenerate-table-qr`, admin-only, split from `manage-tables` the same way Phase 1 split `assign-roles` from `manage-users` | §14 |
| No `user_restaurant`/`user_branch` pivot tables — Phase 1's direct `users.restaurant_id`/`branch_id` columns remain sufficient | §14.4 |
| No `DB::transaction()` wrapping anywhere in Phase 2 — every write is a genuinely single-row operation; concurrency is handled by DB unique constraints + a bounded retry loop, not multi-statement atomicity | §16.6 |
| Explicit query scoping (Policy + Action-level `where` clauses), no automatic global tenant scope | §14.5 |

---

## 6. Database Design

### 6.1 `restaurants`

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(255) | not null |
| slug | VARCHAR(255) | unique, not null (from `name` via `Str::slug`, editable) |
| currency_code | CHAR(3) | not null, default `USD` |
| timezone | VARCHAR(50) | not null, default `UTC` |
| is_active | BOOLEAN | not null, default `true` |
| timestamps | | |

No `deleted_at`. No `tax_rate`/`service_charge_rate` (deliberately deferred — see §8.2).

### 6.2 `branches`

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → `restaurants.id`, **ON DELETE RESTRICT** |
| name | VARCHAR(255) | not null |
| code | VARCHAR(20) | not null, uppercase-normalized |
| address | VARCHAR(500) | nullable |
| phone | VARCHAR(30) | nullable |
| timezone | VARCHAR(50) | nullable — `null` means "inherit the restaurant's timezone" (see §9) |
| is_active | BOOLEAN | not null, default `true` |
| deleted_at | TIMESTAMP | nullable (SoftDeletes — schema-only, no UI action uses it in Phase 2) |
| timestamps | | |

Indexes: `UNIQUE(restaurant_id, code)`, `INDEX(restaurant_id)`.

### 6.3 `dining_tables`

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| branch_id | BIGINT UNSIGNED | FK → `branches.id`, **ON DELETE RESTRICT** |
| table_number | VARCHAR(20) | not null — alphanumeric permitted (e.g. `"12"`, `"Patio 3"`, `"VIP-1"`) |
| capacity | SMALLINT UNSIGNED | not null, default `4` |
| status | VARCHAR(20) | not null, default `active` — backed by the `TableStatus` PHP enum (§10.3) |
| status_reason | VARCHAR(255) | nullable — free-text note for why a table is inactive (e.g. "under repair"); intentionally **not** a new enum value (§10.3) |
| qr_token | VARCHAR(64) | **unique, not null** — permanent identity, plaintext (§12) |
| deleted_at | TIMESTAMP | nullable (SoftDeletes — schema-only, see §10.4) |
| timestamps | | |

Indexes: `UNIQUE(qr_token)`, `UNIQUE(branch_id, table_number)`, `INDEX(branch_id, status)`.

### 6.4 `users` (Phase 2's one migration touching this table)

Adds the FK constraint Phase 1 deferred:

```
users.restaurant_id → restaurants.id   ON DELETE SET NULL
users.branch_id     → branches.id      ON DELETE SET NULL
```

`SET NULL` (not `RESTRICT`) is deliberate here even though every other FK in this schema restricts: a branch or restaurant being removed in some future flow should not be blocked by staff records existing — it should simply un-scope those staff members (they'd need reassignment), which is a safer failure mode for an FK touching the *authentication* table than a hard `RESTRICT` that could make a legitimate branch-closure operation mysteriously fail because of an unrelated staff row.

### 6.5 Relationship summary

| Parent | Child | On delete |
|---|---|---|
| restaurants | branches | RESTRICT |
| branches | dining_tables | RESTRICT |
| restaurants | users.restaurant_id | SET NULL |
| branches | users.branch_id | SET NULL |

---

## 7. Domain Architecture

One domain, not three: `app/Domains/Restaurant/` houses `Restaurant`, `Branch`, and `DiningTable` together, matching the Master Plan's original folder structure. They are one cohesive bounded context (a restaurant's physical structure), not three independent domains that happen to reference each other — splitting them into `Domains/Restaurant`, `Domains/Branch`, `Domains/Table` would create three tiny domains with a rigid, purely-hierarchical dependency chain and no independent reason to exist apart from each other, which is exactly the kind of unjustified subdivision §64 warns against.

```
app/Domains/Restaurant/
├── Actions/
│   ├── UpdateRestaurantAction.php
│   ├── CreateBranchAction.php
│   ├── UpdateBranchAction.php
│   ├── UpdateBranchStatusAction.php
│   ├── CreateTableAction.php
│   ├── UpdateTableAction.php
│   ├── UpdateTableStatusAction.php
│   ├── RegenerateTableQrAction.php
│   └── ResolveTableByQrTokenAction.php
├── DTOs/
│   ├── RestaurantDTO.php
│   ├── BranchDTO.php
│   └── TableDTO.php
├── Enums/
│   └── TableStatus.php
├── Events/
│   └── TableQrRegenerated.php
├── Listeners/
│   └── LogRestaurantActivity.php
├── Http/
│   ├── Controllers/
│   │   ├── RestaurantController.php
│   │   ├── BranchController.php
│   │   ├── TableController.php
│   │   ├── TableQrController.php
│   │   └── QrResolutionController.php   (public — see note below)
│   └── Requests/
│       ├── UpdateRestaurantRequest.php
│       ├── StoreBranchRequest.php
│       ├── UpdateBranchRequest.php
│       ├── StoreTableRequest.php
│       └── UpdateTableRequest.php
├── Models/
│   ├── Restaurant.php
│   ├── Branch.php
│   └── DiningTable.php
├── Policies/
│   ├── RestaurantPolicy.php
│   ├── BranchPolicy.php
│   └── TablePolicy.php
├── Providers/
│   └── RestaurantServiceProvider.php
└── Services/
    ├── TableQrTokenGenerator.php
    └── QrCodeGeneratorService.php
```

`QrResolutionController` lives in this domain (not a new `Domains/QRSession`) because in Phase 2 it does nothing beyond resolving a **permanent** table identity — that responsibility belongs entirely to the Restaurant domain per the brief's own framing (§34: "Phase 2 should only establish the permanent identity needed by this flow"). `Domains/QRSession` is created in Phase 4, when the *temporary* session concept — a genuinely different bounded context — is introduced; this controller is not moved at that point, it simply stops being the last stop and starts handing off to Phase 4's session logic.

No repository layer exists in this domain (§16.4). No `RestaurantServiceProvider` binds anything besides the three Policies — there is nothing else to bind, since there are no repository interfaces and Fortify/Spatie already have their own providers from Phase 1.

---

## 8. Restaurant Domain

### 8.1 Fields — decided, with reasoning for each omission

Per §6.1. `name` is a plain string, not `spatie/laravel-translatable`: Phase 2 has **no customer-facing screen** that would ever render this name in a locale-sensitive way (that begins in Phase 3/4, when a customer-facing menu exists). Making it translatable now means a tabbed EN/AR admin input and a `HasTranslations` cast for zero present benefit — pure speculative complexity. If Phase 3/4 need a bilingual restaurant display name, adding translatability later is a small additive migration (JSON cast + one-time backfill of the existing value into both locale keys), not a breaking change.

### 8.2 Deliberately deferred: `tax_rate`, `service_charge_rate`

The Master Plan's original sketch put these on `restaurants`. This plan refines that: **they do not exist in Phase 2.** They are pricing *business rules*, not restaurant *identity* — they belong with the Orders/Pricing domain (`OrderPricingService`, Phase 5), which is where they'll actually be read and where their validation rules (e.g., "must be a valid percentage") genuinely live. Adding unused pricing columns to a Phase 2 identity table is exactly the kind of "unnecessary configuration" §8 of the brief warns against. Phase 5 adds them via its own additive migration on this same table when it needs them.

### 8.3 No delete, no create-many UI

The brief's business model (§7) requires the schema to support multiple future restaurants, but that is a **multi-tenancy-activation-era** capability (Master Plan §13, roadmap item 1) — not a V1 UI feature. Building a "Restaurant list / create new restaurant" screen now would imply a multi-restaurant operating model the rest of the system (RBAC scoping, Branch/Table ownership, everything in Phase 3 onward) isn't actually built to support yet. Phase 2 therefore builds:

- **A single-record Restaurant Settings screen** (view + update only — name, slug, currency, timezone, active status).
- **A `RestaurantSeeder`** (idempotent, `firstOrCreate`) that provisions the one V1 row during initial setup — this is how the row comes to exist, not a repeated admin-facing "create" action.
- **No delete action, soft or hard**, anywhere in Phase 2's code for Restaurant.

This is flagged as a decision the product owner may want to override — see §28.

### 8.4 Policy

`RestaurantPolicy`:

| Method | Rule |
|---|---|
| `view(User $actor, Restaurant $restaurant)` | `$actor->can('view-restaurant')` and `$actor->restaurant_id === $restaurant->id` |
| `update(User $actor, Restaurant $restaurant)` | `$actor->can('manage-restaurant')` and same scope |

No `create`/`delete` methods — there is no real authorization decision behind an action that doesn't exist (consistent with Phase 1's own stated policy-method philosophy).

The scope check works correctly even though there's only one row today: it compares the actor's `restaurant_id` against the specific `Restaurant` row's own `id`, not against "is there only one restaurant" — so it remains correct, unchanged, the day a second restaurant is ever provisioned.

---

## 9. Branch Domain

Per §6.2. `code` is included (short, admin-chosen, unique per restaurant) because it has genuine, near-term value: future order-number prefixes, staff-facing shorthand in reports, and a stable non-PII label. `slug` is **not** included for Branch — nothing in this system builds a per-branch public URL, so a slug would be speculative.

**Timezone inheritance:** `branches.timezone` is nullable; a `Branch::effectiveTimezone()` accessor returns `$this->timezone ?? $this->restaurant->timezone`. This gives real multi-branch-across-timezones support without forcing every branch record to redundantly repeat the restaurant's timezone when it doesn't differ (the common case).

### 9.1 Policy

`BranchPolicy`:

| Method | Rule |
|---|---|
| `viewAny(User $actor)` | `$actor->can('manage-branches')` |
| `view(User $actor, Branch $branch)` | `$actor->can('manage-branches')` and `$actor->restaurant_id === $branch->restaurant_id` |
| `create(User $actor)` | `$actor->can('manage-branches')` |
| `update(User $actor, Branch $branch)` | as `view` |
| `updateStatus(User $actor, Branch $branch)` | as `view` |

Only `manage-branches` exists (no separate `view-branches`) — this is intentional, not a gap: per Phase 1's matrix, only `admin` (and the `super_admin` bypass) ever touches branches at all, so there is no "different roles need different slices" scenario to justify splitting view from manage, unlike the Table/QR case in §14.

**Critical safeguard (satisfies §19 of the brief directly):** `CreateBranchAction` **never** trusts a client-submitted `restaurant_id`. For any non-`super_admin` actor, the new branch's `restaurant_id` is always set to `$actor->restaurant_id` server-side, regardless of what the form submitted. This closes the exact attack the brief describes — an authorized admin attempting to create a branch under a different restaurant's ID by tampering with the request.

---

## 10. Table Domain

Per §6.3.

### 10.1 `table_number` design

String, not integer (§11 of the brief explicitly asks whether letters should be allowed): real restaurants label tables like `"Patio 3"`, `"VIP-1"`, `"Bar 2"`, not just sequential integers. `UNIQUE(branch_id, table_number)` enforces uniqueness within a branch while allowing different branches to reuse the same label, per the brief's example.

**No separate `display_name` column.** The brief asks whether one is useful; the answer here is no — `table_number` already serves as the single human-readable label for both administrative and (later) customer-facing purposes. Adding a second, separately-editable label field before any concrete requirement demands the distinction is speculative complexity.

**Table number vs. QR identity are structurally independent.** Renaming `table_number` is a plain `UPDATE` on that one column; `qr_token` is untouched by it. This is enforced simply by the fact that they are two unrelated columns with no derivation between them — the architecture makes it *impossible*, not just discouraged, for a rename to affect the QR.

### 10.2 `capacity`

`SMALLINT UNSIGNED`, not nullable, default `4` — a simple, always-present value keeps the create-table form trivial (no "unknown capacity" UI state to design for a Phase 2 feature this minor).

### 10.3 Status: why an enum here but a boolean for Restaurant/Branch

This asymmetry is deliberate, not inconsistent. Restaurant/Branch inactive states have exactly one behavior today: block access. A `TableStatus` enum is justified because **table inactivity has a distinct, real behavioral branch already required by this very phase** — the public QR route (§11) must return a specific, different response for an inactive table versus an unknown token versus an active one (§14/§44 of the brief explicitly require this). That's a genuine typed-state need, not decoration.

`TableStatus: string { case Active = 'active'; case Inactive = 'inactive'; }` — exactly two values. The brief lists `maintenance` as a candidate; it is deliberately **not** included. "Under repair" is representable as `Inactive` + a `status_reason` free-text note ("under repair") without a third enum value, which would otherwise require the public QR route to grow a third response branch for no behavioral difference from plain "inactive." If a genuinely distinct future behavior for "temporarily closed vs. permanently removed" emerges, the enum can grow then — PHP backed enums are additive-safe.

**This enum explicitly does not include `available`/`occupied`/`reserved`.** Those are real-time *operational* states tied to active QR sessions and live orders — Phase 4/5 territory, not Phase 2's administrative "is this table part of the active floor plan" concern. Building them now would be implementing functionality this phase is explicitly scoped to exclude (§6 of the brief).

### 10.4 Soft delete decision

`deleted_at` is added to `branches` and `dining_tables` now, but **no delete UI or Action is built in Phase 2** — there is no code path that can set it yet. This is deliberate schema-readiness, not speculative feature-building: once Orders (Phase 5) exist and reference `dining_table_id`, retrofitting soft-delete onto a table with real foreign-key history is far more disruptive than adding one nullable column to an empty table now. `Restaurant` gets no such column — see §8.3 for why its removal scenario doesn't warrant the same preparation.

`is_active` (operational deactivation, reversible, has a real Phase 2 UI action) and `deleted_at` (lifecycle removal, no Phase 2 UI action yet) are never conflated, mirroring the exact semantic split Phase 1 established for `users.is_active`/`users.deleted_at`.

### 10.5 Policy

`TablePolicy` uses a **two-tier scope check**, reflecting that some staff are restaurant-level (`branch_id` null) and some are branch-scoped:

| Method | Rule |
|---|---|
| `viewAny(User $actor)` | `$actor->can('view-tables')` |
| `view(User $actor, DiningTable $table)` | `$actor->can('view-tables')`, `$actor->restaurant_id === $table->branch->restaurant_id`, **and** (`$actor->branch_id === null` **or** `$actor->branch_id === $table->branch_id`) |
| `create(User $actor, Branch $branch)` | `$actor->can('manage-tables')` + same two-tier scope against `$branch` |
| `update`, `updateStatus` | `manage-tables` + same two-tier scope |
| `regenerateQr(User $actor, DiningTable $table)` | `$actor->can('regenerate-table-qr')` + same two-tier scope (§14) |

`view-tables` is granted to `waiter` in Phase 1's matrix — this Policy correctly allows that today even though Phase 2 builds no waiter-facing screen. That's intentional forward-compatibility: Phase 7 (Waiter workflow) reuses this exact Policy method without needing to touch it, because Phase 1 already anticipated the permission and this Policy already implements the correct check for it.

---

## 11. Permanent QR Architecture

```
Printed QR sticker (permanent, never changes except via explicit regeneration)
        │  encodes only: https://{app-url}/t/{qr_token}
        ▼
GET /t/{qr_token}
        │
        ▼
ResolveTableByQrTokenAction — explicit DB lookup:
  DiningTable::where('qr_token', $token)->first()
        │
   ┌────┼─────────────────┐
   ▼    ▼                 ▼
 not   found,            found,
 found  table inactive    table + branch active
   │    or branch          │
   │    inactive            ▼
   ▼    │              Phase 2: controlled placeholder
 404    ▼              ("You're at Table {number}, {branch}.
      distinct           Ordering will be available soon.")
      "not currently
      available"        Phase 4 (later): same route, same
      message, 200       controller action extended to start
                          a real QrSession instead
```

**Why route resolution is explicit, not Eloquent implicit binding:** the public route parameter is a plain string (`{qrToken}`), resolved manually via `DiningTable::where('qr_token', $qrToken)->firstOrFail()` inside a small Action — not `{table}` with Laravel's automatic route-model binding. This is a deliberate choice, not an oversight: it keeps the security-sensitive public-facing lookup logic fully explicit and reviewable in one place, and avoids any risk of a "convenient" global `getRouteKeyName()` override on `DiningTable` accidentally leaking into the *authenticated admin* routes (`/admin/tables/{table}`), which correctly continue to use ordinary numeric IDs — acceptable there specifically because those routes are Policy-gated (§41 of the brief).

**Route naming:** `/t/{qrToken}` (not `/menu/{token}`) — deliberately neutral. Naming it `/menu/...` in Phase 2 would imply a menu exists behind it, which would misrepresent what this phase actually delivers. The URL a restaurant prints today does not change in Phase 3 or Phase 4 — only the server-side handling behind it grows richer. This stability is the entire point of separating "permanent identity" from "temporary session" as the brief instructs (§34).

**Explicit forward note for Phase 4 (not a Phase 2 decision, documented for continuity):** because there is no separate "valid tokens" ledger — `qr_token` on the `dining_tables` row *is* the single source of truth — regenerating a token is automatically and correctly a full invalidation of the old one, with zero extra bookkeeping. The one edge case Phase 2 does not need to solve, but flags for Phase 4's designers: if an admin regenerates a table's QR while a customer is mid-session at that table, Phase 4's `qr_sessions` row should key off the table's internal `id` (immutable) once a session is established, not off the rotating `qr_token` — so an in-progress session is unaffected by a token rotation that happens to occur mid-visit. This is Phase 4's decision to make, not Phase 2's; it is recorded here only so it isn't rediscovered from scratch later.

---

## 12. QR Security

### 12.1 Token format — why not UUID, ULID, signed, or encrypted

| Option | Verdict | Why |
|---|---|---|
| Sequential DB ID | **Rejected** | Directly the predictable-enumeration pattern §13 of the brief explicitly forbids (`/t/1`, `/t/2`, ...) |
| UUID v4 | Rejected in favor of a simpler alternative | Would work securely, but adds a formatting/parsing convention for no benefit over a plain random string when the app already controls both generation and lookup |
| **ULID** | **Explicitly rejected** | ULIDs are *designed* to be sortable via an embedded timestamp prefix — using one as a secret/opaque token is a direct anti-pattern: it leaks approximate creation time and reduces the effective random search space. Sortability is a feature for primary keys, a liability for an unguessable public token. |
| Signed identifier (HMAC of table ID + `APP_KEY`) | **Rejected** | Couples every table's QR validity to the application's `APP_KEY`. Rotating `APP_KEY` for unrelated security hygiene would silently invalidate **every printed QR code in the restaurant** simultaneously — an unacceptable operational footgun. |
| Encrypted identifier | **Rejected** | Same `APP_KEY` coupling problem as signed identifiers, plus the added cost of decrypting on every lookup instead of a plain indexed `WHERE` clause. |
| **Random opaque token (`Str::random(48)`)** | **Chosen** | No embedded metadata (no timestamp, no table ID, no branch ID), fully decoupled from `APP_KEY`, trivially looked up via a single indexed equality query, length independently tunable for entropy. |

Token length: 48 characters from Laravel's mixed-alphanumeric `Str::random()`, comfortably unguessable, configurable via `config('rms.qr.token_length')` (§59 of the brief). Changing this value after tokens already exist affects only newly-generated tokens, not existing ones — documented as an operational note, not something Phase 2 needs to migrate for.

### 12.2 Storage: plaintext, deliberately

This is the one place this plan's answer differs from how the Master Plan treats a superficially similar value (the Phase 4 *customer session* token, which **is** stored hashed). The reasoning is not inconsistent — the two tokens have fundamentally different security properties:

| | `dining_tables.qr_token` (this phase) | Future `qr_sessions.session_token` (Phase 4) |
|---|---|---|
| Intended visibility | **Meant to be public** — printed on a sticker anyone can read | A bearer secret for one customer's active visit |
| Security goal | Non-guessability / non-enumerability | Confidentiality — must not be recoverable from a DB leak |
| Hashing at rest | **Provides no benefit** — the value is intentionally not secret; hashing only protects something that's supposed to stay hidden | **Required** — this is a genuine bearer-auth credential |

Hashing `qr_token` would add a hash-then-compare step to every single public menu-resolution lookup for zero real security gain. Storing it plaintext, unique, and indexed is the correct, deliberately-reasoned choice — not a shortcut.

### 12.3 Uniqueness, collisions, and concurrency (§43 of the brief)

`TableQrTokenGenerator` generates a candidate token and the DB's `UNIQUE` constraint is the **final** authority (per §43's explicit requirement that application-level checks alone are insufficient). The generator wraps candidate-generation + insert-or-update in a small bounded retry loop (a handful of attempts): on a unique-constraint-violation exception (which, at 48 characters of random entropy, is astronomically unlikely but not impossible to rule out categorically), it regenerates and retries rather than failing the whole request. No `DB::transaction()` is needed for this — a single insert/update statement is already atomic; the retry loop operates around that one statement, not across multiple statements (see §16.6 for why Phase 2 uses no explicit transactions at all).

### 12.4 Regeneration (§33 of the brief)

Supported, admin-only (`regenerate-table-qr`), requires the `password.confirm` middleware (same sensitive-action pattern Phase 1 established for role assignment/deactivation) and an explicit UI confirmation step (§37). `RegenerateTableQrAction` **overwrites** the existing row's `qr_token` — it does not create a new row or keep a "previous tokens" table. This means old-token invalidation is automatic and requires zero extra code: the moment the new value is written, any lookup against the old value simply finds nothing, because nothing in the schema remembers it. Dispatches `TableQrRegenerated` (§16.5) for the log trail.

---

## 13. QR Generation & Storage

**Decision: fully dynamic, never persisted to disk.**

Two authenticated endpoints render the QR **on every request**, from `qr_token` alone:

- `GET /admin/tables/{table}/qr/preview` — inline SVG (via `simplesoftwareio/simple-qrcode`), for on-screen viewing.
- `GET /admin/tables/{table}/qr/download` — PNG, streamed with `Content-Disposition: attachment`, for printing.

**Why not store the generated image (§16 of the brief explicitly asks this):**

1. The image is **100% derivable** from `qr_token` plus the fixed public-URL config — it carries no information that isn't already in the database. Persisting it creates a synchronization liability that has no upside: if `qr_token` regenerates, a stored image instantly becomes wrong and must be actively deleted/regenerated, which is one more failure mode ("forgot to invalidate the old file") for zero benefit.
2. `simple-qrcode` generation, especially SVG, is computationally trivial (sub-millisecond) — there is no performance case for caching it.
3. This is an admin-only, low-frequency operation (a QR is generated/printed once per table, rarely again). The *customer-facing* menu (Phase 3/4) is the actual hot path in this system, and it doesn't touch this code at all.

The Phase 0 `MediaStorageService` abstraction exists and is available, and is **deliberately not used here** — there is nothing to store. This is a considered simplicity decision, not an oversight of the existing abstraction, and it fully satisfies §15's explicit instruction not to overbuild a QR management system.

`config/rms.php` additions (only what's genuinely needed, per §59's explicit "only add values that genuinely need configuration"):

```
qr.public_route_prefix   → "t"      (builds the printed URL: {APP_URL}/t/{token})
qr.token_length           → 48
qr.format                 → informational default for the download endpoint ("png"); preview is always SVG
```

---

## 14. Authorization & Ownership

### 14.1 Permission additions

Exactly **one** new permission is added in Phase 2: `regenerate-table-qr`, assigned only to `admin` (with the existing `super_admin` bypass). Everything else needed already existed from Phase 1's seeded catalog.

| Permission | Status |
|---|---|
| `view-restaurant`, `manage-restaurant` | Already seeded (Phase 1); enforced starting now (§8.4) |
| `manage-branches` | Already seeded; enforced starting now (§9.1) — no separate `view-branches` needed (§9.1) |
| `view-tables`, `manage-tables` | Already seeded; enforced starting now (§10.5) |
| `regenerate-table-qr` | **New.** Admin-only. |

### 14.2 Why `regenerate-table-qr` is split from `manage-tables`

Direct application of the exact same principle Phase 1 used to split `assign-roles` out of `manage-users`: `manager` legitimately needs `manage-tables` (create/edit tables, adjust capacity, deactivate a broken table) for day-to-day operations, but regenerating a table's public identity — invalidating the currently-printed sticker restaurant-wide for that table — is a materially more consequential, infrequent, security-relevant action that shouldn't ride along with routine table editing. This is the second time this exact architectural pattern (split out the more sensitive slice of an otherwise-coarse permission) has been applied in this project, which is a sign the pattern is a genuine, reusable principle rather than a one-off.

### 14.3 Cross-restaurant / cross-branch enforcement

Every mutating Action derives its scope from the **authenticated actor**, never from client-submitted IDs:

- `CreateBranchAction` forces `restaurant_id = $actor->restaurant_id` (§9.1).
- `CreateTableAction` validates the submitted `branch_id` belongs to `$actor`'s own `restaurant_id` (and, if `$actor->branch_id` is set, that it matches exactly) — a branch-scoped manager, if one exists, cannot create a table in a branch they don't belong to even by directly manipulating the form.
- All three Policies (§8.4/§9.1/§10.5) perform the actual `restaurant_id`/`branch_id` comparison as the final gate, independent of whatever the controller/Action already checked — the same defense-in-depth, three-layer model (Spatie capability → Policy scope → Action invariant) Phase 1 established.

### 14.4 No pivot tables for user↔restaurant/branch

The brief (§54) explicitly asks whether Phase 2 needs a `user_restaurant`/`user_branch` many-to-many model. **No.** Phase 1's direct `users.restaurant_id`/`users.branch_id` columns already express everything the current role model needs: a user belongs to exactly one restaurant, and either one specific branch or (when `branch_id` is null) all branches under their restaurant. No current role needs "this manager oversees branches X and Z but not Y" — that would be the actual trigger for a pivot table, and it doesn't exist yet. Introducing one now would be speculative infrastructure for a requirement that hasn't been stated.

### 14.5 No automatic tenant scoping

Scoping is explicit — a `->where('restaurant_id', $actor->restaurant_id)` clause written directly in each Action/Controller query, not an invisible Eloquent global scope. This matches the Master Plan's own roadmap (§13, item 1: a `TenantScope` global scope is explicitly reserved for the real multi-tenancy activation phase). Introducing implicit global scoping now, for a system that has exactly one restaurant, would add a layer of "magic" that makes tests and debugging harder to reason about for no present benefit — and risks becoming the wrong shape once true multi-tenancy actually needs to be designed deliberately.

---

## 15. Routing

`routes/domains/restaurant.php` (management, authenticated) and `routes/domains/qr.php` (public), both loaded exactly the way `routes/domains/auth.php` already is.

### 15.1 Management routes (`restaurant.php`)

| Route | Method | Middleware | Name |
|---|---|---|---|
| `/admin/restaurant` | GET | `permission:view-restaurant` | `restaurant.show` |
| `/admin/restaurant` | PATCH | `permission:manage-restaurant` | `restaurant.update` |
| `/admin/branches` | GET | `permission:manage-branches` | `branches.index` |
| `/admin/branches/create` | GET | `permission:manage-branches` | `branches.create` |
| `/admin/branches` | POST | `permission:manage-branches` | `branches.store` |
| `/admin/branches/{branch}/edit` | GET | `permission:manage-branches` | `branches.edit` |
| `/admin/branches/{branch}` | PATCH | `permission:manage-branches` | `branches.update` |
| `/admin/branches/{branch}/activate` | POST | `permission:manage-branches` | `branches.activate` |
| `/admin/branches/{branch}/deactivate` | POST | `permission:manage-branches` | `branches.deactivate` |
| `/admin/branches/{branch}/tables` | GET | `permission:view-tables` | `tables.index` |
| `/admin/branches/{branch}/tables/create` | GET | `permission:manage-tables` | `tables.create` |
| `/admin/branches/{branch}/tables` | POST | `permission:manage-tables` | `tables.store` |
| `/admin/tables/{table}/edit` | GET | `permission:manage-tables` | `tables.edit` |
| `/admin/tables/{table}` | PATCH | `permission:manage-tables` | `tables.update` |
| `/admin/tables/{table}/activate` | POST | `permission:manage-tables` | `tables.activate` |
| `/admin/tables/{table}/deactivate` | POST | `permission:manage-tables` | `tables.deactivate` |
| `/admin/tables/{table}/qr/preview` | GET | `permission:view-tables` | `tables.qr.preview` |
| `/admin/tables/{table}/qr/download` | GET | `permission:view-tables` | `tables.qr.download` |
| `/admin/tables/{table}/qr/regenerate` | POST | `permission:regenerate-table-qr`, `password.confirm` | `tables.qr.regenerate` |

Table collection routes (`index`/`create`/`store`) are nested under `branches/{branch}` because they're inherently scoped to one branch's context (and `table_number` uniqueness is branch-scoped, per §10.1) — this nesting makes that scope explicit in the URL itself. Member routes (`edit`/`update`/`activate`/QR actions) are flat off `/admin/tables/{table}` once a specific table ID is known, following ordinary Laravel nested-resource convention (nest for collections, flatten once you have the specific record).

All routes in this table sit inside the same authenticated route group Phase 1 established (`auth`, `EnsureUserIsActive`).

### 15.2 Public route (`qr.php`)

| Route | Method | Middleware | Name |
|---|---|---|---|
| `/t/{qrToken}` | GET | `throttle:qr-resolve` | `qr.resolve` |

No authentication middleware — this route is intentionally public. A dedicated named rate limiter (e.g. 60/min per IP) is registered even though the token space is high-entropy, as defense-in-depth against trivial enumeration attempts, consistent with the Master Plan's overall QR security posture. `qrToken` is a plain route parameter, not an Eloquent-bound `{table}` — see §11 for why.

---

## 16. Controllers / Requests / Actions / Services

### 16.1 Controllers (thin, one Action each)

`RestaurantController@show/update`, `BranchController@index/create/store/edit/update/activate/deactivate`, `TableController@index/create/store/edit/update/activate/deactivate`, `TableQrController@preview/download/regenerate`, `QrResolutionController@show` (public). Every method: validate via its Form Request, call exactly one Action, return a response. No conditional business logic inline, matching the Master Plan's and Phase 1's controller standard.

### 16.2 Form Requests

`UpdateRestaurantRequest`, `StoreBranchRequest`, `UpdateBranchRequest`, `StoreTableRequest`, `UpdateTableRequest`. Each `authorize()` delegates to the matching Policy method (§8.4/§9.1/§10.5). `rules()` covers every field from §6, including:

- `StoreBranchRequest`/`UpdateBranchRequest`: `code` — `alpha_num`, `Rule::unique('branches')->where('restaurant_id', ...)` scoped correctly for updates (excluding the current record's own ID).
- `StoreTableRequest`/`UpdateTableRequest`: `table_number` — `Rule::unique('dining_tables')->where('branch_id', ...)`, correctly scoped for updates; `capacity` — integer, min 1; `status` — validated against `TableStatus`'s backed values.

### 16.3 Actions

| Action | Responsibility |
|---|---|
| `UpdateRestaurantAction` | Single-row update from `RestaurantDTO` |
| `CreateBranchAction` | Insert, forcing `restaurant_id` from the actor (§14.3) |
| `UpdateBranchAction` | Single-row update from `BranchDTO` |
| `UpdateBranchStatusAction` | Toggles `is_active` |
| `CreateTableAction` | Validates branch ownership, generates a unique `qr_token` via `TableQrTokenGenerator`, inserts |
| `UpdateTableAction` | Single-row update from `TableDTO` (never touches `qr_token`) |
| `UpdateTableStatusAction` | Toggles `status`/`status_reason` |
| `RegenerateTableQrAction` | Generates a new unique token, overwrites `qr_token`, dispatches `TableQrRegenerated` |
| `ResolveTableByQrTokenAction` | The public lookup: token → table (or the appropriate not-found/inactive result) |

### 16.4 Why no repositories

Every query this domain needs (list branches for a restaurant, list tables for a branch, find a table by `qr_token`) is a single-model, single-condition Eloquent query expressible as a one-line local scope (`Branch::query()->where('restaurant_id', $id)`). None of it has the multi-filter, cross-cutting-reuse complexity that justified `UserRepositoryInterface` in Phase 1 (a staff-listing screen with several independent filter combinations). Introducing `RestaurantRepositoryInterface`/`BranchRepositoryInterface`/`TableRepositoryInterface` here would be ceremony with no real testability or abstraction benefit beyond what Eloquent scopes plus the Action layer already provide — exactly what §30 of the brief instructs against ("do not create these automatically... use repositories only when there is a clear architectural reason"). This is a deliberate "no," not an oversight.

### 16.5 Events

Exactly **one** new event: `TableQrRegenerated(DiningTable $table, User $actor, string $previousTokenHash)` (a hash of the old token, never the plaintext, is logged for correlation without resurrecting a since-invalidated secret in a log file). Listener: `LogRestaurantActivity`, following the identical minimal-log-line pattern Phase 1's `LogAuthActivity` established — writes to the standard log channel only, does **not** touch the not-yet-built `audit_logs` table (same Phase 11 boundary Phase 1 already established).

**`BranchCreated`/`TableCreated` are deliberately not created**, even though they were listed as candidates in the brief. Re-applying the brief's own test honestly ("only use events for meaningful decoupled side effects" — §31): right now, nothing consumes them, and routine creation of a branch or table is ordinary CRUD, not a security-sensitive operation the way QR regeneration or a role change is. Creating events with no listener and no differentiated urgency would be exactly the "events merely because events exist in the architecture" anti-pattern the brief warns against. If a genuine consumer emerges later (e.g., Phase 9 reporting wants a "branches opened this month" metric), that future phase adds the event then, with a real reason.

### 16.6 Why no `DB::transaction()` anywhere in Phase 2

Every write in this domain is a genuinely single-row insert or update. `CreateTableAction`'s token-generation retry loop reads before it writes, but performs exactly one insert; there is no second, related write that could leave the database inconsistent if only one of two statements succeeded. This is different from Phase 1's `RegisterStaffAction`, which genuinely needed a transaction because it performs two related writes (the user row and the Spatie role-assignment pivot row) that must succeed or fail together. Wrapping single-statement operations in a transaction "just in case" would be reflexive pattern use, not an actual atomicity requirement — this plan states plainly that none exists here, rather than adding transactions by default.

---

## 17. Blade UI

```
resources/views/admin/
├── restaurant/
│   └── show.blade.php              (single settings form: name, slug, currency, timezone, active toggle)
├── branches/
│   ├── index.blade.php
│   ├── create.blade.php
│   └── edit.blade.php
└── tables/
    ├── index.blade.php              (scoped to one branch, per the nested route)
    ├── create.blade.php
    └── edit.blade.php               (includes the QR preview/download/regenerate panel)

resources/views/qr/
└── resolve.blade.php                (public — three states: not-found / inactive / active placeholder,
                                       driven by one view's conditional branches, not three separate files)
```

Phase 1's `layouts/app.blade.php` is **extended**, not rebuilt: its nav partial gains "Restaurant", "Branches", "Tables" links, each individually gated by `@can('view-restaurant', ...)` / `@can('manage-branches')` / `@can('view-tables')` — UI-level convenience only, exactly as Phase 1 established; the real gate is still the route middleware and Policy.

Vanilla JS usage is limited to what §57 of the brief permits: a confirmation dialog for destructive-feeling actions (deactivate, QR regeneration) and a small script triggering the QR download response. No client-side state management, no framework.

All forms: `@csrf`, `@error` validation display, Bootstrap 5 classes — same conventions as Phase 1's views.

---

## 18. Localization & RTL/LTR

Extends Phase 1's `lang/en`/`lang/ar` structure — does not introduce a second localization mechanism. New strings: restaurant/branch/table field labels, status labels (`Active`/`Inactive`, and the table-specific inactive-reason display), button labels (Deactivate/Activate/Regenerate QR/Download/Preview), confirmation-dialog text, and the three QR public-page states (not-found, inactive, placeholder).

RTL verification (not redesign, per §39 of the brief): the new admin list/edit screens and the public QR page are checked against Bootstrap 5's RTL utilities and the existing direction-switching mechanism from Phase 0/1 — form field order, table column order, and the QR download/preview icons' alignment in `ar` locale.

---

## 19. Factories & Seeders

### 19.1 Factories

`RestaurantFactory`, `BranchFactory` (state: `forRestaurant(Restaurant $r)`), `DiningTableFactory` (state: `forBranch(Branch $b)`, generates a valid unique `qr_token` by reusing `TableQrTokenGenerator` rather than duplicating the generation logic inline — factories must never drift from the real generation rules).

### 19.2 Seeders

`RestaurantSeeder` — idempotent (`firstOrCreate` keyed on, e.g., `slug`), provisions exactly the one V1 restaurant row. This is a **required system seeder** (run once during initial setup, safe to re-run).

No demo `Branch`/`Table` seed data ships by default — that would be development convenience data, not a system requirement, and the brief explicitly asks these be kept clearly separate (§49). If useful for local development, an optional `DemoBranchTableSeeder` may be added, explicitly excluded from the default `DatabaseSeeder` call chain and documented as dev-only.

**Operational sequencing note (closes an open thread from Phase 1):** the intended first-run flow is `rms:create-super-admin` (Phase 1) → `RestaurantSeeder` (Phase 2) → the super admin uses Phase 1's Staff UI to create the first `admin`, now correctly able to pick the real restaurant ID (validated by the new `exists:restaurants,id` rule added to `StoreStaffRequest`, §3).

---

## 20. Testing Strategy

### 20.1 Unit tests (`tests/Unit/Domains/Restaurant/`)

- `TableQrTokenGeneratorTest` — produces the configured length; produces unique values across many calls; retries and succeeds on a simulated collision.
- `TableStatusTest` — enum value/casting behavior.
- `RestaurantPolicyTest`, `BranchPolicyTest`, `TablePolicyTest` — every method, across same-restaurant/cross-restaurant and (for tables) branch-scoped/restaurant-scoped actor combinations, as Pest datasets.
- DTO round-trip tests for `RestaurantDTO`/`BranchDTO`/`TableDTO`.

### 20.2 Feature tests (`tests/Feature/Domains/Restaurant/`)

- **Restaurant:** authorized update succeeds; unauthorized role gets 403; validation errors surface correctly; no delete route exists (asserted by its absence, not by testing a 404 for a route that was never defined).
- **Branch:** create/update/activate/deactivate by an authorized admin; unauthorized role 403; an admin from a different restaurant cannot view/edit/deactivate another restaurant's branch (403); duplicate `code` within a restaurant rejected, same code in a different restaurant allowed.
- **Table:** create/update/activate/deactivate; branch isolation (a manager scoped to Branch A cannot touch Branch B's tables, if `branch_id` is set); duplicate `table_number` within a branch rejected, same number in a different branch allowed; `qr_token` is generated, unique, and never exposed as sequential.
- **QR resolution:** valid active token → placeholder page (200); valid token on an inactive table → distinct "not currently available" message (200, not a generic error); valid token on a table whose branch is inactive → same distinct message; unknown/malformed token → plain 404 with no information distinguishing "malformed" from "well-formed but nonexistent"; regenerating a token immediately invalidates the old one (old token now 404s, new token resolves).
- **QR management endpoints:** preview/download require `view-tables`; regeneration requires `regenerate-table-qr` **and** password confirmation; a `manager` (who has `manage-tables` but not `regenerate-table-qr`) gets 403 on regeneration specifically, while still succeeding on ordinary table edits — the concrete assertion that proves the permission split in §14.2 actually works.

### 20.3 Security tests (§46 of the brief, explicit)

Unauthorized users blocked from all management routes; cross-restaurant and cross-branch access blocked even with a directly-guessed valid numeric ID; an invalid QR token reveals nothing distinguishing why it failed; an inactive table cannot be used as a functioning public entry point (confirmed distinct from "active" in the actual response); QR regeneration provably invalidates the previous token (not just "is claimed to").

### 20.4 Test data strategy

Follows whatever Phase 0/1 already established (RefreshDatabase vs. transactions, SQLite vs. MySQL) — confirmed during the audit (§2), not redecided here. No second test-database strategy is introduced.

### 20.5 Coverage goals

`TableQrTokenGenerator`, all three Policies, `RegenerateTableQrAction`: 100% of branching logic (this is the phase's security-critical surface, held to the same bar Phase 1 set for its own critical logic). Overall Phase 2 code: ≥ 85%, consistent with the Master Plan's targets.

---

## 21. Security Review

| Concern | Implementation |
|---|---|
| Predictable QR tokens | Rejected by design — random 48-char opaque token, no sequential ID exposure (§12.1) |
| Token storage | Plaintext, deliberately — not a secret by design, see §12.2 for the explicit reasoning distinguishing it from a real bearer token |
| Enumeration attempts against the public QR route | `throttle:qr-resolve` rate limiter, in addition to the token's own entropy |
| Cross-restaurant access | `restaurant_id` comparison in every Policy method; server-derived, never client-submitted, `restaurant_id` on create (§14.3) |
| Cross-branch access | Two-tier scope check in `TablePolicy` (§10.5) |
| Guessed numeric IDs on authenticated routes | Acceptable per §41 of the brief precisely because every such route is Policy-gated — verified by the cross-scope feature tests (§20.3), not assumed |
| Sensitive-action protection | `password.confirm` on QR regeneration, matching Phase 1's precedent for role assignment/deactivation |
| Mass assignment | Explicit `$fillable` on all three models; `qr_token` and `status` are **excluded** from `Branch`/`DiningTable` mass-assignment paths reachable from a Form Request — they are set only inside `CreateTableAction`/`RegenerateTableQrAction`/`UpdateTableStatusAction`, never via a generic `Model::create($request->validated())` call |
| Information leakage on invalid QR | A malformed token and a well-formed-but-nonexistent token both produce the same plain 404 — no signal about which case occurred |
| Logging | `TableQrRegenerated`'s log line records a hash of the old token, never the plaintext; no per-request logging of ordinary QR scans (see §21.1) |

### 21.1 Deliberately not logged

Every hit to `/t/{token}` is **not** individually logged beyond Laravel's default request logging. Logging every miss (most of which will be automated scanners/bots probing random paths, not real attack attempts against a 48-character random token) would produce volume with no operational value at V1 scale. If abuse patterns are observed in production, that becomes an observability concern for a later phase, not a reason to add bespoke logging now.

---

## 22. Static Analysis & Code Quality

Same standard as Phase 0/1, verified rather than re-established:

```bash
./vendor/bin/pint
./vendor/bin/phpstan analyse   # only if configured in Phase 0
./vendor/bin/pest
npm run build
```

PSR-12 formatting, explicit return types, constructor injection, small focused classes — no new tooling introduced in Phase 2.

---

## 23. Ordered Implementation Tasks

**Rollback philosophy (applies to every task below):** no task in this phase performs a destructive Git operation or a destructive migration. Every migration in Phase 2 is purely additive (new tables, or a new FK constraint added to an existing nullable column) — the corresponding `down()` method drops only what that specific migration added, and running it is always safe because nothing downstream depends on Phase 2's schema yet (Phase 3 hasn't been built). If a task fails partway, the safe recovery is: roll back only that task's own migration (`php artisan migrate:rollback --step=1`), fix the issue, and re-run — never a broader reset.

**P2‑T01 — Audit existing project & Git safety check**
- *Purpose:* Establish real ground truth (§2) before any change.
- *Files affected:* none (read-only).
- *Dependencies:* none.
- *Implementation details:* Run every check in §2's table; run `git status`/`git branch`/`git log -n 5`. If uncommitted changes exist, leave them untouched and recommend a checkpoint commit first.
- *Validation:* audit findings documented against §2/§4's assumptions.
- *Expected result:* Confirmed, current ground truth to build on.
- *Rollback notes:* N/A — read-only.

**P2‑T02 — Verify Phase 0 foundation still intact**
- *Purpose:* Confirm Phase 0 deliverables Phase 2 depends on (domain scaffolding, Bootstrap 5, Pest, localization, `config/rms.php`, quality tooling) are present.
- *Files affected:* none, or minimal missing-scaffolding creation only.
- *Dependencies:* P2‑T01.
- *Implementation details:* Cross-check against the Phase 1 plan's own §4 table (same items, now re-verified).
- *Validation:* every item present/gap-flagged.
- *Expected result:* No Phase 2 work proceeds on an undocumented assumption.
- *Rollback notes:* N/A.

**P2‑T03 — Verify Phase 1 implementation state**
- *Purpose:* Confirm Phase 1's actual delivered shape (§3).
- *Files affected:* none.
- *Dependencies:* P2‑T01.
- *Implementation details:* Confirm roles/permissions seeded (including the five not-yet-enforced Phase 2 permissions), `users.restaurant_id`/`branch_id` exist unconstrained, `UserPolicy`/`EnsureUserIsActive`/Fortify pipeline intact.
- *Validation:* `php artisan tinker` → `Permission::pluck('name')` includes `view-restaurant`, `manage-restaurant`, `manage-branches`, `view-tables`, `manage-tables`.
- *Expected result:* Confirmed integration surface.
- *Rollback notes:* N/A.

**P2‑T04 — Document any deviations found**
- *Purpose:* Per §27/§70 — no silent redesign.
- *Files affected:* a short deviation note (documentation only, not code).
- *Dependencies:* P2‑T02, P2‑T03.
- *Implementation details:* For each divergence from this plan's assumptions, record: what was expected, what was found, whether it's compatible, and (if not) a proposed change awaiting approval before proceeding.
- *Validation:* every divergence has a written disposition.
- *Expected result:* Zero silent architecture changes.
- *Rollback notes:* N/A.

**P2‑T05 — Install `simplesoftwareio/simple-qrcode`**
- *Purpose:* Required dependency for §13.
- *Files affected:* `composer.json`, `composer.lock`.
- *Dependencies:* P2‑T01.
- *Implementation details:* `composer require simplesoftwareio/simple-qrcode`; confirm Laravel 12 / PHP 8.2+ compatibility of the resolved version.
- *Validation:* `composer show simplesoftwareio/simple-qrcode`.
- *Expected result:* Package available.
- *Rollback notes:* `composer remove simplesoftwareio/simple-qrcode` if the version proves incompatible; no other file depends on it yet.

**P2‑T06 — Create `restaurants` migration**
- *Purpose:* §6.1.
- *Files affected:* one new migration.
- *Dependencies:* P2‑T02.
- *Implementation details:* Columns exactly per §6.1; `slug` unique.
- *Validation:* `php artisan migrate` succeeds; schema matches §6.1 exactly.
- *Expected result:* Table ready.
- *Rollback notes:* `php artisan migrate:rollback --step=1` immediately after this migration — safe, nothing yet depends on this table.

**P2‑T07 — Create `branches` migration**
- *Purpose:* §6.2.
- *Files affected:* one new migration.
- *Dependencies:* P2‑T06.
- *Implementation details:* Columns per §6.2; `UNIQUE(restaurant_id, code)`; FK `RESTRICT`; `SoftDeletes`.
- *Validation:* schema matches §6.2; FK constraint verified via an attempted insert with an invalid `restaurant_id` (expected failure).
- *Expected result:* Table ready.
- *Rollback notes:* Roll back this migration only; `restaurants` (T06) is unaffected since nothing yet references `branches`.

**P2‑T08 — Create `dining_tables` migration**
- *Purpose:* §6.3.
- *Files affected:* one new migration.
- *Dependencies:* P2‑T07.
- *Implementation details:* Columns per §6.3; `UNIQUE(qr_token)`, `UNIQUE(branch_id, table_number)`; FK `RESTRICT`; `SoftDeletes`.
- *Validation:* schema matches §6.3; both unique constraints verified via attempted duplicate inserts.
- *Expected result:* Table ready.
- *Rollback notes:* Roll back this migration only.

**P2‑T09 — Add FK constraint to `users.restaurant_id`/`branch_id`; extend Phase 1's staff validation**
- *Purpose:* Fulfills Phase 1's explicitly deferred FK (§3).
- *Files affected:* one new migration (`ALTER TABLE users ADD CONSTRAINT ...`); `StoreStaffRequest`, `UpdateStaffRequest` (Phase 1 files — this is the one deliberate touch documented in §3).
- *Dependencies:* P2‑T06, P2‑T07.
- *Implementation details:* `ON DELETE SET NULL` for both (§6.4, reasoning given there); add `exists:restaurants,id` / `exists:branches,id` to the two Form Requests' existing rules — no other rule changes.
- *Validation:* attempting to set a `users.restaurant_id` to a non-existent ID now fails at the DB level; existing Phase 1 staff-creation feature tests still pass unmodified.
- *Expected result:* Referential integrity closes the loop Phase 1 opened deliberately.
- *Rollback notes:* Roll back only the constraint-adding migration (`ALTER TABLE users DROP FOREIGN KEY ...` in its `down()`); revert the two Form Request edits independently if needed — they are not coupled to the migration succeeding.

**P2‑T10 — Create `TableStatus` enum**
- *Purpose:* §10.3.
- *Files affected:* `app/Domains/Restaurant/Enums/TableStatus.php`.
- *Dependencies:* none beyond project scaffolding.
- *Implementation details:* Backed string enum, exactly two cases (`Active`, `Inactive`).
- *Validation:* unit test confirms casting to/from the `dining_tables.status` column.
- *Expected result:* Typed status ready for the model cast.
- *Rollback notes:* Delete the file; nothing depends on it until T11.

**P2‑T11 — Create Eloquent models**
- *Purpose:* §7/§8/§9/§10.
- *Files affected:* `Restaurant.php`, `Branch.php`, `DiningTable.php`.
- *Dependencies:* P2‑T06–T10.
- *Implementation details:* Relationships (`Restaurant hasMany Branch`, `Branch belongsTo Restaurant hasMany DiningTable`, `DiningTable belongsTo Branch`); explicit `$fillable` per §21's mass-assignment table; `TableStatus` enum cast on `DiningTable::status`; `Branch::effectiveTimezone()` accessor (§9); `SoftDeletes` on `Branch`/`DiningTable` only.
- *Validation:* `php artisan tinker` — relationships traverse correctly in both directions; mass-assignment of `qr_token`/`status` via a generic `create()` call is confirmed blocked.
- *Expected result:* Models ready for the rest of the domain.
- *Rollback notes:* Model files can be safely deleted/reverted independently of the migrations (schema and model are decoupled files).

**P2‑T12 — Build `RestaurantDTO`, `BranchDTO`, `TableDTO`**
- *Purpose:* §5 architecture decision (DTOs used for these three, one each covering both create/update).
- *Files affected:* three new DTO files.
- *Dependencies:* P2‑T11.
- *Implementation details:* Readonly properties matching each model's fillable fields; `fromArray()`/`toArray()` per the existing `Shared/DTOs/BaseDTO` convention if established in Phase 0.
- *Validation:* unit round-trip tests.
- *Expected result:* Typed contracts ready for the Actions.
- *Rollback notes:* Independent files; safe to delete/redo without affecting migrations or models.

**P2‑T13 — Build `TableQrTokenGenerator`**
- *Purpose:* §12.3.
- *Files affected:* `app/Domains/Restaurant/Services/TableQrTokenGenerator.php`.
- *Dependencies:* P2‑T08.
- *Implementation details:* `Str::random(config('rms.qr.token_length'))`; bounded retry loop on a unique-constraint violation.
- *Validation:* the unit test in §20.1.
- *Expected result:* Reusable, single source of truth for token generation (used by both `CreateTableAction`/`RegenerateTableQrAction` and the factory, §19.1).
- *Rollback notes:* Isolated service file; safe to revise independently.

**P2‑T14 — Build `QrCodeGeneratorService`**
- *Purpose:* §13.
- *Files affected:* `app/Domains/Restaurant/Services/QrCodeGeneratorService.php`.
- *Dependencies:* P2‑T05, P2‑T11.
- *Implementation details:* Wraps `simplesoftwareio/simple-qrcode`; `previewSvg(DiningTable $table): string`, `downloadPng(DiningTable $table): StreamedResponse` — both build the encoded URL from `config('rms.qr.public_route_prefix')` + `qr_token`, no disk I/O.
- *Validation:* manual check that both a rendered SVG and a downloaded PNG decode (via any QR reader) back to the correct `/t/{token}` URL.
- *Expected result:* Dynamic QR rendering ready.
- *Rollback notes:* Isolated service; safe to revise independently, no persisted state to clean up (§13).

**P2‑T15 — Extend `RolePermissionSeeder` with `regenerate-table-qr`**
- *Purpose:* §14.1/§14.2.
- *Files affected:* `database/seeders/RolePermissionSeeder.php` (Phase 1 file, additively extended per §3).
- *Dependencies:* P2‑T03.
- *Implementation details:* Add the permission via `findOrCreate`; assign to `admin` only via the existing `syncPermissions()` pattern — no change to any other role's existing assignments.
- *Validation:* re-run the seeder; `Role::findByName('admin')->permissions->pluck('name')` includes `regenerate-table-qr`; `Role::findByName('manager')->permissions->pluck('name')` does **not**.
- *Expected result:* Permission catalog correctly extended, idempotently.
- *Rollback notes:* Re-running the seeder after reverting the code change re-converges roles to their prior state (Phase 1's seeder is declarative via `syncPermissions()`), so no manual DB cleanup is needed.

**P2‑T16 — Build `RestaurantPolicy`, `BranchPolicy`, `TablePolicy`**
- *Purpose:* §8.4/§9.1/§10.5.
- *Files affected:* three new Policy files.
- *Dependencies:* P2‑T11, P2‑T15.
- *Implementation details:* Exactly the methods and rules specified in each section above.
- *Validation:* the Policy dataset tests (§20.1).
- *Expected result:* Authorization surface complete.
- *Rollback notes:* Independent files.

**P2‑T17 — Build `RestaurantServiceProvider`; register in the domain aggregator**
- *Purpose:* §7.
- *Files affected:* `app/Domains/Restaurant/Providers/RestaurantServiceProvider.php`; registration in `DomainServiceProvider`.
- *Dependencies:* P2‑T16.
- *Implementation details:* Registers the three Policies against their models; nothing else to bind (no repositories, §16.4).
- *Validation:* `Gate::forUser($admin)->allows('update', $restaurant)` resolves correctly.
- *Expected result:* Policies wired.
- *Rollback notes:* Deregister/delete independently of models/migrations.

**P2‑T18 — Build Form Requests**
- *Purpose:* §16.2.
- *Files affected:* five new Form Request files.
- *Dependencies:* P2‑T16.
- *Implementation details:* `authorize()` per Policy; `rules()` per §16.2, including branch/restaurant-scoped uniqueness rules correctly excluding the current record on update.
- *Validation:* invalid payloads (duplicate code/table_number within scope, out-of-range capacity, invalid status) rejected with 422.
- *Expected result:* No unvalidated input reaches an Action.
- *Rollback notes:* Independent files.

**P2‑T19 — Build Actions**
- *Purpose:* §16.3.
- *Files affected:* nine new Action files (table in §16.3).
- *Dependencies:* P2‑T12, P2‑T13, P2‑T18.
- *Implementation details:* Each exactly as specified; `CreateBranchAction`/`CreateTableAction` enforce the server-derived-scope safeguard (§14.3); none wrapped in `DB::transaction()` (§16.6).
- *Validation:* covered by the feature tests in §20.2.
- *Expected result:* Core business logic complete.
- *Rollback notes:* Independent files; no schema impact.

**P2‑T20 — Build `TableQrRegenerated` event + `LogRestaurantActivity` listener**
- *Purpose:* §16.5.
- *Files affected:* `Events/TableQrRegenerated.php`, `Listeners/LogRestaurantActivity.php`.
- *Dependencies:* P2‑T19 (`RegenerateTableQrAction` dispatches it).
- *Implementation details:* Listener logs a hash of the previous token, never the plaintext.
- *Validation:* unit test confirms no plaintext token ever appears in a logged payload.
- *Expected result:* Regeneration is traceable without resurrecting an invalidated secret.
- *Rollback notes:* Independent files.

**P2‑T21 — Build Controllers**
- *Purpose:* §16.1.
- *Files affected:* five new Controller files.
- *Dependencies:* P2‑T18, P2‑T19, P2‑T14.
- *Implementation details:* Thin, one Action per method.
- *Validation:* code review confirms no inline business logic.
- *Expected result:* HTTP layer complete.
- *Rollback notes:* Independent files.

**P2‑T22 — Build `QrResolutionController` + wire `ResolveTableByQrTokenAction`**
- *Purpose:* §11.
- *Files affected:* `QrResolutionController.php` (public).
- *Dependencies:* P2‑T19.
- *Implementation details:* Exactly the three-branch response logic in §11's diagram; no session/menu logic.
- *Validation:* the QR resolution feature tests (§20.2).
- *Expected result:* Public permanent-identity resolution working.
- *Rollback notes:* Independent file; route (T23) can be disabled without affecting anything else.

**P2‑T23 — Configure routes**
- *Purpose:* §15.
- *Files affected:* `routes/domains/restaurant.php`, `routes/domains/qr.php`; register the `qr-resolve` rate limiter.
- *Dependencies:* P2‑T21, P2‑T22.
- *Implementation details:* Exactly the two route tables in §15.
- *Validation:* `php artisan route:list --path=admin` and `--path=t` match §15 exactly.
- *Expected result:* Complete, correctly guarded route surface.
- *Rollback notes:* Route files can be emptied/reverted without touching any other layer.

**P2‑T24 — Build admin Blade views**
- *Purpose:* §17.
- *Files affected:* views listed in §17.
- *Dependencies:* P2‑T23.
- *Implementation details:* Bootstrap 5, CSRF, validation display, confirmation dialogs for deactivate/regenerate.
- *Validation:* manual smoke test of every screen as `admin` and as `manager` (manager sees no regenerate-QR control, per §14.2).
- *Expected result:* Functional management UI.
- *Rollback notes:* Independent files.

**P2‑T25 — Build public QR resolution view**
- *Purpose:* §17.
- *Files affected:* `resources/views/qr/resolve.blade.php`.
- *Dependencies:* P2‑T22.
- *Implementation details:* Three conditional states, no menu/session content.
- *Validation:* manual check of all three states via real scans/URLs in both locales.
- *Expected result:* Working public placeholder.
- *Rollback notes:* Independent file.

**P2‑T26 — Extend authenticated layout nav**
- *Purpose:* §17.
- *Files affected:* `layouts/app.blade.php` (Phase 1 file, additively extended).
- *Dependencies:* P2‑T24.
- *Implementation details:* Add three permission-gated nav links; no structural layout changes.
- *Validation:* nav items appear/disappear correctly per role in manual testing.
- *Expected result:* Discoverable UI without touching Phase 1's layout structure.
- *Rollback notes:* Additive change; revert the specific nav lines if needed.

**P2‑T27 — Localization pass**
- *Purpose:* §18.
- *Files affected:* `lang/en/*`, `lang/ar/*` (extended).
- *Dependencies:* P2‑T24, P2‑T25.
- *Implementation details:* Translate every string introduced by this phase.
- *Validation:* manual check of both locales including RTL rendering.
- *Expected result:* Fully bilingual Phase 2 UI.
- *Rollback notes:* Additive files/keys only.

**P2‑T28 — Build factories**
- *Purpose:* §19.1.
- *Files affected:* three new factory files.
- *Dependencies:* P2‑T11, P2‑T13.
- *Implementation details:* `DiningTableFactory` reuses `TableQrTokenGenerator`, does not duplicate its logic.
- *Validation:* factories produce valid, relationship-respecting records in a quick tinker/test run.
- *Expected result:* Test data ready.
- *Rollback notes:* Independent files.

**P2‑T29 — Build `RestaurantSeeder`**
- *Purpose:* §19.2.
- *Files affected:* `database/seeders/RestaurantSeeder.php`; optionally `DemoBranchTableSeeder.php`, explicitly excluded from `DatabaseSeeder`'s default chain.
- *Dependencies:* P2‑T11.
- *Implementation details:* `firstOrCreate`, idempotent.
- *Validation:* running twice produces exactly one row.
- *Expected result:* V1's restaurant row provisioned safely, in any environment.
- *Rollback notes:* Re-running is always safe; no destructive path exists in this seeder.

**P2‑T30 — Unit tests**
- *Purpose:* §20.1.
- *Files affected:* files listed there.
- *Dependencies:* corresponding implementation tasks.
- *Implementation details:* as specified.
- *Validation:* `./vendor/bin/pest --filter=Domains\\Restaurant` green.
- *Expected result:* Business-logic correctness locked in.
- *Rollback notes:* N/A (tests only).

**P2‑T31 — Feature & security tests**
- *Purpose:* §20.2/§20.3.
- *Files affected:* files listed there.
- *Dependencies:* P2‑T30 and all implementation tasks.
- *Implementation details:* as specified, including the explicit manager-cannot-regenerate-QR assertion.
- *Validation:* full HTTP-level suite green.
- *Expected result:* End-to-end confidence, including the ownership/isolation guarantees.
- *Rollback notes:* N/A.

**P2‑T32 — Quality gates, documentation, final Definition-of-Done verification**
- *Purpose:* §22/§25/§62.
- *Files affected:* minor style fixes if any; `README.md`/architecture notes updated with the new domain, the new config keys, and the new `regenerate-table-qr` permission.
- *Dependencies:* all above.
- *Implementation details:* Run Pint, PHPStan (if configured), full Pest suite, `npm run build`; walk §25's checklist line by line.
- *Validation:* all green; every DoD line checked.
- *Expected result:* Phase 2 formally complete; Phase 3 may begin.
- *Rollback notes:* N/A — this task only verifies and documents.

---

## 24. Verification Commands

| Command | Why / when | Success means | If it fails |
|---|---|---|---|
| `php artisan about` | After T09 | Confirms env, DB connection, cache/queue drivers unchanged | Investigate before proceeding — Phase 2 assumes the same env Phase 1 verified |
| `php artisan migrate:status` | After each migration task (T06–T09) | Every Phase 2 migration shows `Ran` | Roll back per that task's Rollback Notes, fix, retry |
| `php artisan route:list --path=admin` | After T23 | Matches §15.1 exactly | Check route file for typos/missing group middleware |
| `php artisan route:list --path=t` | After T23 | Matches §15.2 exactly | Same as above |
| `./vendor/bin/pest` | After T30/T31, and again at T32 | All Phase 2 (and full-suite) tests green | Fix the specific failing test/implementation; do not skip |
| `./vendor/bin/pint --test` | T32 | No style violations | Run `./vendor/bin/pint` (without `--test`) to auto-fix, then re-verify |
| `./vendor/bin/phpstan analyse` | T32, only if configured from Phase 0 | No new errors | Address findings or, if a false positive, document why in the PR/commit |
| `npm run build` | T32 | Vite build succeeds, no new frontend errors | Check for accidental non-Bootstrap dependency creep in the new views |

Never run `composer create-project`, `laravel new`, `git reset --hard`, `git clean -fd`, or any destructive command as part of this phase's verification.

---

## 25. Definition of Done

- [ ] Audit (P2‑T01–T04) completed and documented; every Phase 0/1 dependency confirmed or gap-flagged.
- [ ] `restaurants`, `branches`, `dining_tables` exist with exactly the columns/constraints in §6.
- [ ] `users.restaurant_id`/`branch_id` now carry real FK constraints (`SET NULL`); Phase 1's staff Form Requests validate against them.
- [ ] `regenerate-table-qr` is the only new permission; assigned to `admin` only; all five Phase-1-seeded restaurant/branch/table permissions are now genuinely enforced.
- [ ] `RestaurantPolicy`, `BranchPolicy`, `TablePolicy` are the sole authorization decision points for this domain; no scattered role checks anywhere.
- [ ] Cross-restaurant and cross-branch access is provably blocked (feature-tested, not assumed), including via directly-guessed numeric IDs on authenticated routes.
- [ ] `table_number` is unique per branch; `branches.code` is unique per restaurant; both verified at the DB level, not just app validation.
- [ ] `qr_token` is a random, non-sequential, plaintext, unique, indexed 48-character string; never derived from or coupled to `APP_KEY`.
- [ ] QR images are generated dynamically on every request; no QR file is ever written to disk.
- [ ] QR regeneration works, requires `regenerate-table-qr` + password confirmation, and provably invalidates the previous token.
- [ ] The public `/t/{token}` route resolves only permanent table identity and shows a controlled placeholder — no customer session, menu, cart, or order logic exists anywhere in the diff.
- [ ] No Menu, Orders, Kitchen, Payment, or Reporting functionality exists anywhere in the diff.
- [ ] Blade/Bootstrap 5 UI works for Restaurant/Branch/Table management; Arabic and English both work; RTL renders correctly.
- [ ] Full Pest suite (unit + feature + security) is green.
- [ ] Pint (and PHPStan, if established) pass with no new violations.
- [ ] `README.md`/architecture documentation updated with the new domain, config keys, and permission.
- [ ] No unrelated files were changed beyond the two explicitly documented Phase 1 touches (§3).
- [ ] No architectural decision was silently changed; any deviation found during the audit was documented and (if architectural) approved before implementation.
- [ ] Git history is clean; no destructive commands were run.

---

## 26. Expected Final Project Tree

```
app/
└── Domains/
    ├── Auth/                                     [unchanged from Phase 1, except the two documented Form Request edits]
    └── Restaurant/
        ├── Actions/
        │   ├── UpdateRestaurantAction.php          [created]
        │   ├── CreateBranchAction.php               [created]
        │   ├── UpdateBranchAction.php                [created]
        │   ├── UpdateBranchStatusAction.php           [created]
        │   ├── CreateTableAction.php                   [created]
        │   ├── UpdateTableAction.php                    [created]
        │   ├── UpdateTableStatusAction.php               [created]
        │   ├── RegenerateTableQrAction.php                [created]
        │   └── ResolveTableByQrTokenAction.php             [created]
        ├── DTOs/
        │   ├── RestaurantDTO.php                            [created]
        │   ├── BranchDTO.php                                 [created]
        │   └── TableDTO.php                                   [created]
        ├── Enums/
        │   └── TableStatus.php                                 [created]
        ├── Events/
        │   └── TableQrRegenerated.php                           [created]
        ├── Listeners/
        │   └── LogRestaurantActivity.php                         [created]
        ├── Http/
        │   ├── Controllers/
        │   │   ├── RestaurantController.php                       [created]
        │   │   ├── BranchController.php                            [created]
        │   │   ├── TableController.php                              [created]
        │   │   ├── TableQrController.php                             [created]
        │   │   └── QrResolutionController.php                        [created, public]
        │   └── Requests/
        │       ├── UpdateRestaurantRequest.php                        [created]
        │       ├── StoreBranchRequest.php                              [created]
        │       ├── UpdateBranchRequest.php                              [created]
        │       ├── StoreTableRequest.php                                 [created]
        │       └── UpdateTableRequest.php                                [created]
        ├── Models/
        │   ├── Restaurant.php                                              [created]
        │   ├── Branch.php                                                   [created]
        │   └── DiningTable.php                                               [created]
        ├── Policies/
        │   ├── RestaurantPolicy.php                                          [created]
        │   ├── BranchPolicy.php                                              [created]
        │   └── TablePolicy.php                                               [created]
        ├── Providers/
        │   └── RestaurantServiceProvider.php                                  [created]
        └── Services/
            ├── TableQrTokenGenerator.php                                       [created]
            └── QrCodeGeneratorService.php                                       [created]

config/
└── rms.php                                                                       [extended — qr.* keys]

database/
├── migrations/
│   ├── xxxx_create_restaurants_table.php                                          [created]
│   ├── xxxx_create_branches_table.php                                              [created]
│   ├── xxxx_create_dining_tables_table.php                                          [created]
│   └── xxxx_add_restaurant_branch_fk_to_users_table.php                             [created]
├── factories/
│   ├── RestaurantFactory.php                                                        [created]
│   ├── BranchFactory.php                                                             [created]
│   └── DiningTableFactory.php                                                        [created]
└── seeders/
    ├── RolePermissionSeeder.php                                                       [extended, Phase 1 file]
    ├── RestaurantSeeder.php                                                            [created]
    └── DemoBranchTableSeeder.php                                                        [created, optional/dev-only]

resources/
├── lang/{en,ar}/                                                                         [extended]
└── views/
    ├── layouts/app.blade.php                                                              [extended nav, Phase 1 file]
    ├── admin/{restaurant,branches,tables}/*.blade.php                                       [created]
    └── qr/resolve.blade.php                                                                  [created, public]

routes/
└── domains/
    ├── restaurant.php                                                                         [created]
    └── qr.php                                                                                   [created]

tests/
├── Unit/Domains/Restaurant/*                                                                     [created]
└── Feature/Domains/Restaurant/*                                                                    [created]

Untouched (explicitly out of scope):
Domains/Menu/, Domains/QRSession/, Domains/Orders/, Domains/Kitchen/,
Domains/Payment/, Domains/Reporting/ — all remain empty/absent.
```

---

## 27. Risks / Possible Conflicts

| Risk | Impact | Likelihood | Mitigation |
|---|---|---|---|
| Phase 0/1 doesn't actually match this plan's assumptions once really audited | High (blocks Phase 2) | Medium, since no real audit has occurred yet in this session | P2‑T01–T04 surface this immediately, before any Phase-2-specific code is written |
| `simplesoftwareio/simple-qrcode`'s resolved version has API differences from what's assumed | Low–Medium | Low | T05/T14 verify the actual package API via its own docs at install time rather than trusting this document's method names blindly |
| Adding the `users` FK constraint (T09) fails because Phase 1-era data already contains orphaned `restaurant_id`/`branch_id` values | Medium | Low (Phase 1 had no way to write a non-null value into these columns except via `RegisterStaffAction`, which only Phase 2 onward gives real IDs to validate against) | T09's migration should include a pre-flight check/cleanup step (null out any orphaned values) before adding the constraint, documented in the migration itself |
| The decision not to build a "create new restaurant" UI (§8.3) is discovered mid-Phase-2 to be needed sooner than expected | Low | Low | Flagged explicitly in §28 for sign-off before implementation begins |
| Deferring `tax_rate`/`service_charge_rate` off `restaurants` (§8.2) creates friction when Phase 5 needs them | Low (purely additive migration when that time comes) | Low | Documented explicitly now so Phase 5's plan isn't surprised by their absence |
| QR token collision on `Str::random(48)` | Negligible in practice | Extremely low | DB unique constraint is the final authority regardless; retry loop handles the theoretical case (§12.3) |
| Public `/t/{token}` route becomes a target for scraping/enumeration bots even though tokens are unguessable | Low (wasted requests, not a real breach vector) | Medium (any public endpoint attracts scanners) | `throttle:qr-resolve` rate limiter; deliberately no per-request logging noise (§21.1) |

---

## 28. Decisions Requiring Approval

Everything **not** listed here is a standard implementation detail the Developer Agent may proceed with directly.

1. **No "create new restaurant" / restaurant list UI in Phase 2 (§8.3).** Alternative: build it now, accepting that it implies more multi-restaurant capability than the rest of the system currently supports.
2. **`tax_rate`/`service_charge_rate` deliberately excluded from `restaurants` in Phase 2 (§8.2).** Alternative: add them now (as the Master Plan's original sketch had them), even though nothing reads them until Phase 5.
3. **Restaurant/Branch names as plain strings, not `spatie/laravel-translatable` (§8.1/§9).** Alternative: make them translatable now for future customer-facing display, accepting the added admin-UI complexity (tabbed EN/AR inputs) today for no current reader of that data.
4. **QR token stored plaintext (§12.2).** Alternative: hash it at rest anyway, purely as a defense-in-depth convention consistent with how other tokens in the system are handled, accepting the added lookup cost and the fact that it protects a value that's intentionally public.
5. **QR images generated dynamically, never stored (§13).** Alternative: persist generated images via `MediaStorageService` for a marginally faster repeat-download experience, accepting the token-regeneration synchronization liability this reintroduces.
6. **`branches`/`dining_tables` deletion behavior: `is_active` for now, `deleted_at` present in schema but no delete UI/Action built (§10.4).** Alternative: build a real (soft) delete action now, if the product owner anticipates needing to remove mistakenly-created branches/tables before Phase 5 gives them any historical significance.
7. **`BranchCreated`/`TableCreated` events not created (§16.5).** Alternative: create them now anyway, anticipating a Phase 9 reporting consumer, accepting an event with no current listener.

---

## 29. Phase 3 Readiness

Phase 3 (Menu) receives from Phase 2:

- A working `Restaurant` record to scope `menu_categories`/`menu_items` against (`restaurant_id` FK, same pattern this phase used throughout).
- `RestaurantPolicy`'s scoping pattern to copy directly for `MenuPolicy` — same `$actor->restaurant_id === $entity->restaurant_id` shape, no new authorization concept to invent.
- The already-seeded `view-menu`/`manage-menu` permissions (Phase 1), ready for Phase 3 to enforce exactly the way Phase 2 enforced its own five — the same "seed early, enforce per-domain" pattern, now proven twice.
- A stable public URL contract (`/t/{token}`) that Phase 3 does **not** need to touch — Phase 3 builds the menu content and its own admin screens; it does not yet wire the public QR route to display that menu (that wiring is Phase 4's job, once customer sessions exist to gate it).

**What must remain untouched by Phase 3:** the `restaurants`/`branches`/`dining_tables` schema (Phase 3 only reads `restaurant_id` for scoping, never alters these tables except via its own additive migration if it needs a new column on `restaurants` — unlikely), `qr_token`'s generation/regeneration logic, and the `/t/{token}` route's Phase 2 placeholder behavior (it stays exactly as-is until Phase 4 deliberately extends its controller action). Phase 3 is purely additive: new tables, new domain, new permissions already reserved — no reason to modify anything Phase 2 delivered.
