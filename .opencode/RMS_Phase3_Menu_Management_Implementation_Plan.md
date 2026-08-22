# Phase 3 Implementation Plan — Menu Management
## Restaurant Management System (RMS)

**Stack:** Laravel 12, PHP 8.2+, MySQL 8, Blade, Bootstrap 5, Vanilla JS, Vite, Pest, Laravel Fortify, spatie/laravel-permission, spatie/laravel-translatable
**Status:** Planning only — no application code, migrations, models, controllers, Blade files, or tests generated, per instructions.
**Builds on:** the Master RMS Implementation Plan, the Phase 1 (Auth & RBAC), and Phase 2 (Restaurant/Branch/Table/QR) plans already delivered. This document integrates with both rather than re-deriving them, and explicitly reconciles two places where it refines earlier tentative sketches (menu add-ons, restaurant locale configuration — see §4/§16).

---

## 1. Executive Summary

Phase 3 gives the RMS its sellable content: `MenuCategory` and `MenuItem`, bilingual (EN/AR) via `spatie/laravel-translatable`, priced safely in `DECIMAL(10,2)`, with a clean distinction between *active* (published at all) and *available* (orderable right now) — and, because Phase 2 already made multi-branch a real V1 capability, a **branch-level override mechanism** (sparse pivot, not per-branch duplication) so the same item can cost differently or be unavailable at one branch without copying the whole menu. It reuses Phase 1's already-seeded `view-menu`/`manage-menu` permissions without adding a single new one, reuses Phase 0's storage abstraction for images, and ships a read-only, N+1-safe, branch-aware public menu that Phase 4's QR-session flow will call into directly rather than rebuild.

Phase 3 deliberately fires **zero new domain events** and creates **zero repositories** — both considered and rejected with reasoning, not omitted by default. It also deliberately chooses simple up/down reorder controls over full drag-and-drop, for accessibility and simplicity reasons explained in §20.

---

## 2. Phase Objective

By the end of Phase 3:

- Admins/managers can create, edit, (soft-)delete, reorder, and toggle categories and items through a Bootstrap 5 admin UI.
- Every category and item name is required in both English and Arabic; descriptions are optional per locale with sensible fallback behavior.
- Prices are stored as `DECIMAL(10,2)`, validated to at most two decimal places, displayed via the restaurant's own `currency_code` (Phase 2).
- An item can be *active* (part of the menu at all) independently of *available* (orderable right now) — and either can vary by branch via a sparse override, without duplicating the item.
- Menu images use Phase 0's storage abstraction exclusively, are re-encoded on upload, and are never referenced via raw `Storage::` calls from the Menu domain.
- A read-only, locale-aware, RTL/LTR-correct public menu exists at a stable route, safe from N+1 queries, ready for Phase 4 to render inside a real customer session without rebuilding its query logic.
- No cart, order, QR session, kitchen, waiter, cashier, payment, or reporting code exists anywhere in the diff.

---

## 3. Current Project Audit

No live repository was available to inspect in this session, consistent with the three prior planning documents. This plan is written against **the Phase 0 foundation as assumed in the Master Plan** and **the Phase 1/Phase 2 designs as delivered in their own plans** — not against verified code. The table below is the Developer Agent's mandatory first real action.

| Check | Command / inspection | What it confirms for Phase 3 |
|---|---|---|
| Git state | `git status`, `git branch`, `git log -n 5` | No uncommitted work at risk; checkpoint commit recommended if anything is pending |
| PHP/Composer/Node | `php -v`, `composer -V`, `node -v`, `npm -v` | Matches the PHP 8.2+/Laravel 12 baseline; no surprise version drift since Phase 2 |
| Dependencies | `composer.json`/`.lock`, `package.json`/`.lock` | `laravel/fortify`, `spatie/laravel-permission` present (Phase 1); `simplesoftwareio/simple-qrcode` present (Phase 2); an image-processing library (e.g. Intervention Image) either already present from Phase 0 or needs adding now (§17) |
| Domain scaffolding | `app/Domains/Auth`, `app/Domains/Restaurant`, `app/Domains/DomainServiceProvider.php`, `app/Shared/*` | Confirms where `app/Domains/Menu/*` is placed and how it registers, matching the existing pattern exactly |
| Phase 1 RBAC (real state) | `Role::all()`, `Permission::all()` (tinker) | Confirms `view-menu`/`manage-menu` are already seeded (per Phase 1's decision to seed the full future catalog early) and which roles actually hold them today, before Phase 3 writes a single Policy against an assumption |
| Phase 2 Restaurant/Branch/Table | inspect `Domains/Restaurant/Models/*`, `RestaurantPolicy`, `BranchPolicy` | Confirms the exact scoping pattern (`$actor->restaurant_id === $entity->restaurant_id`) Phase 3's Policies will copy, and confirms `restaurants.currency_code` exists for price display |
| Storage abstraction | inspect `Shared/Services/MediaStorageService.php` (or wherever Phase 0 placed it) | Confirms its actual method signatures before `MenuItemImageService` wraps it — do not assume a shape that wasn't verified |
| Localization | `lang/en`, `lang/ar`, locale-resolution middleware | Confirms the existing bilingual mechanism Phase 3's admin/public menu views plug into |
| Routes | `routes/domains/auth.php`, `routes/domains/restaurant.php`, `routes/domains/qr.php` | Confirms the domain-route-loading convention `routes/domains/menu.php` will follow |
| `users` table | `php artisan migrate:status` | Confirms Phase 2's T09 (FK constraint on `restaurant_id`/`branch_id`) actually landed |
| Tests | `tests/Pest.php`, existing Phase 1/2 test suites | Confirms they still pass **before** Phase 3 starts (a pre-existing failure is a Phase 2 regression to flag, not a Phase 3 problem to silently absorb) |

**Rule, unchanged from Phase 1/2:** anything above that doesn't match this plan's assumptions is a documented deviation (§31), not a silent redesign.

---

## 4. Assumptions

| # | Topic | Assumption |
|---|---|---|
| D1 | Session context | No live repo inspected this session; plan written against the Master Plan/Phase 1/Phase 2 plans, reconciled against reality by the Developer Agent's audit (§3) |
| D2 | Image processing library | Phase 0's storage abstraction exists; whether it already includes re-encoding (e.g. via Intervention Image) is unverified — Phase 3 verifies first (T06) and installs only if genuinely absent |
| D3 | Menu add-ons/variants/modifiers | The Master Plan's original sketch tentatively included an optional `menu_item_addons` table "even if UI ships later." **This plan refines that:** no add-on/variant/modifier concept is built in Phase 3 at all — see §11.1 for the full reasoning. This supersedes the earlier tentative sketch, not contradicts a firm decision (the Master Plan itself called it optional) |
| D4 | Restaurant locale configuration | The Master Plan sketched `restaurants.supported_locales`/`default_locale` columns; Phase 2's delivered schema (deliberately trimmed) does not include them. **This plan resolves that gap with app-level config, not a new restaurant column** — see §16.1 for the full reasoning |
| D5 | Restaurant/branch cardinality | Exactly one `restaurants` row, one-or-more `branches` rows exist per Phase 2 |
| D6 | No caching layer yet | The public menu is served directly from the database in Phase 3 — see §24 for why, and what would trigger adding one later |

---

## 5. Existing Phase 1–2 Integration

### Reused, unmodified

- Phase 1: `Gate::before` super-admin bypass, `UserPolicy`'s scoping pattern (copied, not re-derived, for `MenuCategoryPolicy`/`MenuItemPolicy`), `EnsureUserIsActive`, `permission`/`role` middleware aliases, the already-seeded `view-menu` (admin, manager, waiter, kitchen_staff) and `manage-menu` (admin, manager) permissions — **Phase 3 adds zero new permissions** (§9), a deliberately more conservative choice than Phase 2's one addition, explained in §9.2.
- Phase 2: `Restaurant` model (for `restaurant_id` scoping and `currency_code`), `Branch` model (for the branch-override pivot), the domain-route-loading convention, the `RestaurantPolicy`/`BranchPolicy` scoping shape, the layout nav-extension pattern.

### No touches to Phase 1/2 files

Unlike Phase 2 (which made two small, explicitly-documented touches to Phase 1 files), Phase 3 makes **zero** touches to any Phase 1 or Phase 2 file. Every Phase 2 permission (`view-restaurant`, `manage-restaurant`, `manage-branches`, `view-tables`, `manage-tables`, `regenerate-table-qr`) and every Phase 1 permission is already correctly in place; Phase 3 only reads `view-menu`/`manage-menu`, which were already seeded and already correctly shaped. This is confirmed, not assumed — P3‑T03 verifies it for real before anything is built.

---

## 6. Business & Architectural Decisions

Load-bearing calls this plan makes, listed here as a map of "what was decided, where to find why":

| Decision | Where |
|---|---|
| Branch-specific menu behavior: **Option C** — restaurant-owned items, sparse branch-override pivot for price/availability | §13 |
| No add-ons/variants/modifiers/allergens/schedules built in Phase 3 | §11.1 |
| Category visibility driven only by its own `is_active` — never cascades from child item availability, and no `menu_category_branch` pivot | §15.3 |
| Prices: `DECIMAL(10,2)`, Eloquent `decimal:2` cast (string), no Money value object yet | §14 |
| Locale set for menu content: app-level config (`config('rms.locales')`), not a new `restaurants` column | §16.1 |
| Name required in both locales at save time; description optional per locale | §16.2 |
| Public-menu missing-description behavior: omit the block, no cross-language fallback (contrast with admin-side fallback) | §16.4 |
| Images: re-encoded on upload via an image-processing step, UUID filenames, exclusively through the Phase 0 storage abstraction, never persisted through raw `Storage::` calls | §17 |
| No repositories for Menu; complex public-menu query lives in one `PublicMenuQueryService`, not scattered, not a repository | §8.3 |
| Reordering: simple up/down adjacent-swap actions, not drag-and-drop | §20 |
| Zero new domain events in Phase 3 | §22 |
| Zero new permissions in Phase 3 — the kitchen/waiter "86 an item" use case is explicitly deferred to Phase 6/7, not decided here | §9.2 |
| No caching layer for the public menu yet | §24 |

---

## 7. Database Design

Implements the Option C branch-override architecture justified in §13.

### 7.1 `menu_categories`

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → `restaurants.id`, **ON DELETE RESTRICT** |
| name | JSON | not null, translatable (`spatie/laravel-translatable`) |
| description | JSON | nullable, translatable |
| sort_order | INT UNSIGNED | not null, default `0` |
| is_active | BOOLEAN | not null, default `true` |
| deleted_at | TIMESTAMP | nullable (SoftDeletes) |
| timestamps | | |

Indexes: `INDEX(restaurant_id, is_active, sort_order)`.

### 7.2 `menu_items`

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| restaurant_id | BIGINT UNSIGNED | FK → `restaurants.id`, **ON DELETE RESTRICT** (denormalized alongside `menu_category_id`, mirroring Phase 2's `dining_tables` convention of carrying both `branch_id` and `restaurant_id` for direct restaurant-scoped queries) |
| menu_category_id | BIGINT UNSIGNED | FK → `menu_categories.id`, **ON DELETE RESTRICT** |
| name | JSON | not null, translatable |
| description | JSON | nullable, translatable |
| price | DECIMAL(10,2) | not null |
| image_path | VARCHAR(255) | nullable |
| is_active | BOOLEAN | not null, default `true` |
| is_available | BOOLEAN | not null, default `true` — restaurant-level default, overridable per branch (§13) |
| sort_order | INT UNSIGNED | not null, default `0` — scoped **within its category**, not global |
| deleted_at | TIMESTAMP | nullable (SoftDeletes) |
| timestamps | | |

Indexes: `INDEX(menu_category_id, is_active, is_available, sort_order)`, `INDEX(restaurant_id)`.

### 7.3 `menu_item_branch` (sparse override pivot)

| Column | Type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| menu_item_id | BIGINT UNSIGNED | FK → `menu_items.id`, **ON DELETE CASCADE** (an override row has no independent meaning without its item) |
| branch_id | BIGINT UNSIGNED | FK → `branches.id`, **ON DELETE CASCADE** (same reasoning) |
| price_override | DECIMAL(10,2) | nullable — `null` means "no price override, inherit `menu_items.price`" |
| is_available_override | BOOLEAN | nullable — `null` means "no availability override, inherit `menu_items.is_available`"; `true`/`false` is an explicit override |
| timestamps | | |

Indexes: `UNIQUE(menu_item_id, branch_id)`, `INDEX(branch_id)`.

**Why `CASCADE` here breaks from this project's usual `RESTRICT` default:** every other FK in this system defaults to `RESTRICT` specifically to prevent silent data loss of records with independent meaning (Master Plan convention). A `menu_item_branch` row has **no** independent meaning — it is purely a modifier on a specific (item, branch) pair. If the item or branch it modifies is gone, the override is meaningless, not "orphaned data worth protecting." This mirrors the Master Plan's own treatment of genuinely-dependent child rows like `order_items`.

**Sparse, not dense:** this table contains a row only for an (item, branch) pair that has an actual override — not one row per item per branch. A single-branch restaurant (the common V1 case) needs zero rows here, ever. This is the direct, deliberate answer to "avoid duplicating menu definitions unnecessarily" (§10 of the brief).

### 7.4 Effective value resolution (used everywhere price/availability is read)

```
effectivePrice(item, branchId):
    override = menu_item_branch row for (item.id, branchId), if any
    if override exists and override.price_override is not null:
        return override.price_override
    return item.price

effectiveAvailable(item, branchId):
    override = menu_item_branch row for (item.id, branchId), if any
    if override exists and override.is_available_override is not null:
        return override.is_available_override
    return item.is_available
```

This logic lives in exactly one place (a model method on `MenuItem`, §12), never re-implemented inline in a view or query.

---

## 8. Domain Architecture

```
app/Domains/Menu/
├── Actions/
│   ├── CreateMenuCategoryAction.php
│   ├── UpdateMenuCategoryAction.php
│   ├── DeleteMenuCategoryAction.php
│   ├── MoveMenuCategoryAction.php
│   ├── CreateMenuItemAction.php
│   ├── UpdateMenuItemAction.php
│   ├── DeleteMenuItemAction.php
│   ├── ToggleMenuItemActiveAction.php
│   ├── ToggleMenuItemAvailabilityAction.php
│   └── MoveMenuItemAction.php
├── DTOs/
│   ├── MenuCategoryDTO.php
│   └── MenuItemDTO.php
├── Http/
│   ├── Controllers/
│   │   ├── MenuCategoryController.php
│   │   ├── MenuItemController.php
│   │   └── PublicMenuController.php     (public)
│   └── Requests/
│       ├── StoreMenuCategoryRequest.php
│       ├── UpdateMenuCategoryRequest.php
│       ├── StoreMenuItemRequest.php
│       └── UpdateMenuItemRequest.php
├── Models/
│   ├── MenuCategory.php
│   └── MenuItem.php
├── Policies/
│   ├── MenuCategoryPolicy.php
│   └── MenuItemPolicy.php
├── Providers/
│   └── MenuServiceProvider.php
└── Services/
    ├── MenuItemImageService.php
    └── PublicMenuQueryService.php
```

### 8.1 One domain, two entities, one pivot — no third "Branch Override" domain

`menu_item_branch` is a plain Eloquent pivot accessed through `MenuItem`'s relationships, not a domain concept of its own. It does not get its own model class beyond what `belongsToMany`/a thin pivot accessor needs, and it lives conceptually inside `Domains/Menu`, not `Domains/Restaurant` — even though it references `branches`, the override is fundamentally a *menu* concern (what this item costs/whether it's sellable), not a *restaurant structure* concern.

### 8.2 No `Domains/Menu/Repositories`

Per §19 of the brief and Phase 2's own established repository policy: every query this domain needs (categories for a restaurant, items for a category, the branch-aware public menu) is expressible as an Eloquent local scope or a small dedicated service — none of it has the multi-filter, cross-cutting-reuse complexity that justified `UserRepositoryInterface` in Phase 1. This is a deliberate "no," re-evaluated fresh for this domain rather than copied by default.

### 8.3 Why `PublicMenuQueryService` exists but is not a repository

The public menu query (categories → items, eager-loaded, branch-override-aware, locale-aware, active/available-filtered, correctly ordered) is genuinely complex enough to deserve one reviewable, testable home rather than living inline in a Controller. But it is a **concrete class, not a repository interface** — nothing will ever swap its Eloquent implementation for another persistence mechanism, which is the actual justification a repository pattern requires. Introducing `MenuRepositoryInterface` purely to wrap one complex query would be interface-for-its-own-sake. `PublicMenuQueryService::forBranch(Branch $branch, string $locale): Collection` is the single call site both `PublicMenuController` (Phase 3) and Phase 4's future QR-session-driven menu rendering will use — this is the concrete reuse boundary the brief asks Phase 3 to prepare (§15/§18), without needing a repository to achieve it.

### 8.4 Controllers stay thin — same convention, no exceptions

Every Controller method here validates via its Form Request and calls exactly one Action, exactly as established in Phase 1/2. `UpdateMenuCategoryAction`/`UpdateMenuItemAction` are kept as real Actions even though their bodies are close to a single Eloquent `update()` call — not because each one is independently complex, but because the project has an unbroken "Controller calls exactly one Action" convention since Phase 1, and putting a raw Eloquent call directly in a Controller would be the actual architectural violation, not the thin Action wrapping it.

---

## 9. Authorization & Policies

### 9.1 Permissions used (all pre-existing, none new)

| Permission | Roles (per Phase 1's actual seeded matrix) | Used for |
|---|---|---|
| `view-menu` | admin, manager, waiter, kitchen_staff | Viewing categories/items in the admin UI (the public menu itself needs **no** permission — it's unauthenticated, see §18) |
| `manage-menu` | admin, manager | Every mutation: create/update/delete/toggle/move, for both categories and items |

No split exists between "manage categories" and "manage items," and no split exists between "edit" and "toggle active/available" — all are gated by the single `manage-menu` permission. This mirrors §9.2 of Phase 1's precedent (`manage-menu` was already defined at the business-capability level, not fragmented) and is not revisited here without a concrete reason to fragment it (none exists — see §9.2 for the one candidate that was considered and explicitly deferred).

### 9.2 Deliberately not added: a narrower "toggle availability" permission

A real-world instinct here is that `kitchen_staff`/`waiter` might reasonably need to flag "we're out of the salmon" without full menu-editing rights — the same shape of reasoning that justified splitting `regenerate-table-qr` out of `manage-tables` in Phase 2. This was considered and **explicitly deferred, not decided**: Phase 3 builds no kitchen or waiter UI at all (that's Phase 6/7), so there is no screen this permission would be consumed by yet. Phase 2's `regenerate-table-qr` addition was justified because Phase 2 itself built the capability that permission gated; adding a speculative `toggle-menu-availability` permission now, with no Phase 3 consumer, would cross from "seed early, enforce per-domain" (Phase 1's legitimate pattern) into "invent a grant nobody can use yet." This is flagged in §32 as a near-term recommendation for whichever of Phase 6/7 builds first, not a Phase 3 decision.

### 9.3 Policies

`MenuCategoryPolicy`:

| Method | Rule |
|---|---|
| `viewAny(User $actor)` | `$actor->can('view-menu')` |
| `view(User $actor, MenuCategory $category)` | `view-menu` + `$actor->restaurant_id === $category->restaurant_id` |
| `create(User $actor)` | `$actor->can('manage-menu')` |
| `update(User $actor, MenuCategory $category)` | `manage-menu` + same scope |
| `delete(User $actor, MenuCategory $category)` | `manage-menu` + same scope (the zero-items guard, §11.3, is enforced in the Action, not the Policy — the Policy answers "is this actor allowed to attempt this," the Action answers "is this specific deletion currently safe," per the same three-layer model Phase 1 established) |
| `move(User $actor, MenuCategory $category)` | `manage-menu` + same scope |

`MenuItemPolicy`: identical shape (`viewAny`, `view`, `create`, `update`, `delete`, `move`), plus:

| Method | Rule |
|---|---|
| `toggleActive(User $actor, MenuItem $item)` | `manage-menu` + same scope |
| `toggleAvailability(User $actor, MenuItem $item)` | `manage-menu` + same scope |

No branch-level authorization narrowing exists here (unlike `TablePolicy`'s two-tier restaurant/branch check in Phase 2) — menu management is restaurant-scoped only, because `manage-menu` is only ever held by `admin`/`manager`, and Phase 1's matrix does not give either of them a meaningfully-restrictive `branch_id` for menu purposes (a manager managing a restaurant's shared menu content isn't the same shape of concern as a waiter only being allowed to see their own branch's tables). If a future role needs branch-scoped menu editing specifically, that's a new requirement to design for then, not a gap in this plan.

---

## 10. Validation

Every mutating endpoint uses a Form Request; `authorize()` delegates to the matching Policy method exactly as established in Phase 1/2.

`StoreMenuCategoryRequest`/`UpdateMenuCategoryRequest`:

| Field | Rules |
|---|---|
| `name.en`, `name.ar` | required, string, max 150 |
| `description.en`, `description.ar` | nullable, string, max 1000 |
| `is_active` | boolean |

`StoreMenuItemRequest`/`UpdateMenuItemRequest`:

| Field | Rules |
|---|---|
| `menu_category_id` | required, `exists:menu_categories,id`, **and** must belong to the actor's own `restaurant_id` (custom rule — a `manage-menu` admin from restaurant A must not be able to assign an item to restaurant B's category, mirroring Phase 2's server-derived-scope safeguard) |
| `name.en`, `name.ar` | required, string, max 150 |
| `description.en`, `description.ar` | nullable, string, max 1000 |
| `price` | required, numeric, min `0`, max `99999999.99`, regex `^\d+(\.\d{1,2})?$` (rejects more than 2 decimal places rather than silently rounding — §14) |
| `is_active`, `is_available` | boolean |
| `image` | nullable (create/update without changing image), `image`, `mimes:jpeg,jpg,png,webp` (explicitly **not** `svg` — see §17.3), `max:4096` (KB) |

Branch-override submission (on the item edit form, §19) is validated separately per branch row: `price_override` nullable numeric with the same regex/min/max as `price`; `is_available_override` nullable boolean — both genuinely optional per branch, per §7.3's sparse design.

All validation messages are localized via the existing `lang/{en,ar}/validation.php` mechanism — no new localization system.

---

## 11. Menu Categories

### 11.1 Deferred concepts, and why

| Concept | Deferred? | Reasoning |
|---|---|---|
| A separate `Menu` wrapper entity (e.g. distinct "Breakfast Menu"/"Dinner Menu") | **Deferred** | `Restaurant` already is the owning entity for a single menu; a distinct wrapper would only earn its place if multiple named, time-scoped menus were a stated requirement — they aren't. That's effectively `MenuSchedule`, deferred below for the same reason. |
| `MenuItemVariant` (sizes) | **Deferred** | No stated requirement; adding it now means designing price-per-variant before there's a real item needing it. |
| `ModifierGroup`/`Modifier` (add-ons) | **Deferred — refines the Master Plan's tentative sketch (D3)** | The Master Plan itself called this "optional... even if UI ships later." With no Orders domain yet to consume an add-on selection, building the data model now is speculative. When Phase 5 (Orders) needs it, it's a clean additive migration with a real consumer immediately behind it. |
| `Allergen` | **Deferred** | No stated requirement; a food-safety feature that deserves its own deliberate design (icons, filtering, legal-disclaimer language) rather than being bolted on as an afterthought here. |
| `MenuSchedule`/`MenuAvailability` (time-based, e.g. breakfast-only) | **Deferred** | Real complexity (time windows, timezone interaction with Phase 2's per-branch timezone). `is_available` as a manually-toggled flag covers the actual V1 need; time-based automation is a genuine future enhancement, not a V1 requirement. |
| `MenuItemOption` | **Deferred** | Same reasoning as variants/modifiers. |

Every deferred concept above is additive when it does arrive — nothing in Phase 3's schema needs to change to accommodate any of them later.

### 11.2 Category fields (see §7.1 for the schema)

Translated `name` (required both locales), translated `description` (optional both locales), `sort_order`, `is_active`, restaurant ownership. No branch applicability for categories — see §15.3 for why a category-level branch pivot was considered and rejected.

### 11.3 Delete strategy: soft delete, guarded

`MenuCategory` gets `SoftDeletes` (`deleted_at`). The "Delete" UI action performs a soft delete only — there is no hard-delete path anywhere in Phase 3, consistent with the pattern Phase 1 (`users`) and Phase 2 (`branches`/`dining_tables`) already established: `is_active` for reversible operational toggling, `deleted_at` for lifecycle removal.

**Deletion with existing items (§26 of the brief, explicit):** `DeleteMenuCategoryAction` requires the category to have zero non-deleted items before it will proceed — `$category->items()->count() === 0`, else it returns a clear validation error ("Remove or reassign this category's items first"). This is an **application-level guard**, backed by the DB's `RESTRICT` FK as the final, defense-in-depth authority (the same layered-safety shape used throughout this project) — it deliberately does **not** cascade-delete items (too dangerous — a category delete should never silently delete real menu content) and does not allow a category with items to disappear while orphaning them.

### 11.4 Actions

| Action | Real logic beyond a bare Eloquent call |
|---|---|
| `CreateMenuCategoryAction` | Forces `restaurant_id` from the actor's own scope (never trusts client input, mirroring Phase 2's `CreateBranchAction`); assigns `sort_order` = current max + 1 (appends to the end) |
| `UpdateMenuCategoryAction` | Thin passthrough, kept for controller-thinness consistency (§8.4) |
| `DeleteMenuCategoryAction` | The zero-items guard above |
| `MoveMenuCategoryAction` | Swaps `sort_order` with the adjacent sibling (§20); wrapped in `DB::transaction()` because it is a genuine two-row related write — unlike Phase 2's conclusion that no Phase 2 action needed a transaction, this one does, for the same reason Phase 1's `RegisterStaffAction` did: two writes must succeed or fail together |

---

## 12. Menu Items

### 12.1 Active vs. available — the precise distinction

| | Meaning | Who sees it on the public menu |
|---|---|---|
| `is_active = false` | Not part of the menu at all (discontinued, seasonal, withdrawn) | Fully hidden — not rendered anywhere |
| `is_active = true`, effectively unavailable (own `is_available=false` or a branch override) | Normally on the menu, temporarily can't be ordered (out of an ingredient) | **Shown**, with a distinct "currently unavailable" visual treatment — not hidden |

This is the direct, concrete answer to the brief's explicit question ("is it hidden or shown as unavailable?") and matches ordinary restaurant-menu UX: customers generally expect to see the full menu even if one item is briefly 86'd, rather than have items vanish unexplained. Full effective-value resolution logic is in §7.4, implemented once as a `MenuItem` model method, never re-implemented inline.

### 12.2 No inventory management

`is_available` is a manually-toggled flag, set by staff through the admin UI (§9.2 — always via `manage-menu`, no automated stock-driven toggling in Phase 3). There is no quantity, no stock count, no automatic depletion logic anywhere in this domain, per the brief's explicit instruction.

### 12.3 Actions

| Action | Real logic beyond a bare Eloquent call |
|---|---|
| `CreateMenuItemAction` | Forces `restaurant_id` from actor scope; validates `menu_category_id` belongs to that same restaurant (§10); assigns `sort_order` = max + 1 **within its category**; coordinates image storage via `MenuItemImageService` (§17) |
| `UpdateMenuItemAction` | Thin passthrough for non-image fields (§8.4); coordinates image **replacement** via `MenuItemImageService` when a new file is submitted |
| `DeleteMenuItemAction` | Soft delete; no dependency guard needed yet (no domain references `menu_item_id` until Phase 5's Orders — this Action will need the same style of guard `DeleteMenuCategoryAction` has once Orders exists, flagged here for Phase 5's own plan to pick up, not solved speculatively now); the item's image file is **not** deleted on soft delete (it might be restored; orphan-file cleanup is an explicitly deferred concern, §17.5) |
| `ToggleMenuItemActiveAction` | Flips `is_active` — kept as a **separate** Action from `ToggleMenuItemAvailabilityAction`, not consolidated the way Phase 1 consolidated `UserActivated`/`UserDeactivated` into one event: those were two states of *one* flag, whereas `is_active`/`is_available` are two genuinely independent flags (all four combinations are meaningful), so consolidating them would conflate two different questions rather than simplify one |
| `ToggleMenuItemAvailabilityAction` | Flips `is_available` (restaurant-level; branch overrides are edited through the item edit form's override rows, not through this single-flag toggle) |
| `MoveMenuItemAction` | Swaps `sort_order` with the adjacent sibling **within the same category only** — moving an item to a different category is a normal edit (`menu_category_id` change via `UpdateMenuItemAction`), not a reorder operation. Wrapped in `DB::transaction()`, same reasoning as `MoveMenuCategoryAction` |

---

## 13. Branch-Specific Menu Architecture

### 13.1 The three options, compared

| | Option A — item belongs to branch | Option B — fully shared, no variation | **Option C (chosen)** — restaurant-owned + sparse branch override |
|---|---|---|---|
| Data duplication | High — a chain with 5 overlapping-menu branches needs 5x the rows for shared items | None | None for the common case; one small override row only where a branch genuinely differs |
| Editing a shared item (e.g. a price change affecting all branches) | Must update N rows | One update | One update (the restaurant-level value), unless a branch has its own override |
| Branch-specific pricing | Native, but at the cost of duplication above | **Not supported at all** — a hard limitation the brief explicitly requires the architecture to avoid | Native, via `price_override`, no duplication |
| Branch-specific availability | Native, same duplication cost | Not supported | Native, via `is_available_override` |
| Query complexity | Simple (no join) | Simplest (no join) | One extra small, indexed join against a typically-tiny or empty table |
| Future-proofing for the stated scenarios (§10 of the brief: differing availability/pricing per branch) | Satisfies them, expensively | **Fails to satisfy them at all** — would require a breaking schema change later | Satisfies them directly, cheaply |

**Option B is rejected outright**, not just deprioritized: the brief explicitly lists "item available in Branch A but not Branch B" and "different prices per branch" as scenarios "the architecture should support," and Option B makes both structurally impossible without a later breaking change. **Option A is rejected** because it reintroduces exactly the duplication problem the brief separately warns against ("avoid duplicating menu definitions unnecessarily"). **Option C is chosen.**

### 13.2 Why sparse, not a dense (every item × every branch) pivot

A dense pivot — one row per item per branch, always — would still avoid true content duplication (translations/description live once, on the item), but it reintroduces an operational form of the same problem: a single-branch V1 restaurant would need one row per item anyway for no reason, and adding a new branch would require backfilling a full set of override rows for every existing item just to represent "no change." The sparse design means: **no override rows exist unless a branch genuinely differs from the restaurant default**, which is both the common case (fully satisfied with zero extra rows) and the exceptional case (fully satisfied with exactly the rows needed, no more).

### 13.3 Category-level branch variation: considered, not built as a separate mechanism

The brief also lists "category availability by branch" as a scenario to support. This is satisfied **through the existing item-level override**, not a second, parallel `menu_category_branch` pivot: if every item in a category is branch-overridden to unavailable, that category is *effectively* unavailable at that branch (shown, but every item marked unavailable — see §15.3 for why the category itself still renders rather than vanishing). Building a redundant category-level pivot for a capability the item-level pivot already provides would violate "do not create unnecessary tables" (§25 of the brief). If a genuinely distinct future need arises — hiding a whole category at a branch outright, rather than "all its items happen to be unavailable" — that is a small, clearly-scoped additive migration then, not a gap today.

---

## 14. Pricing

- **Database type:** `DECIMAL(10,2)` on `menu_items.price` and both `menu_item_branch` override columns — never a floating-point type, per the brief's explicit instruction and the Master Plan's established convention.
- **PHP representation:** Eloquent's built-in `decimal:2` cast, which returns a **string** (e.g. `"12.50"`), not a float — this avoids reintroducing floating-point imprecision in PHP that the DB type was chosen to avoid. **No custom Money value object or library (e.g. `brick/money`) is introduced in Phase 3** — there is no arithmetic happening yet (no subtotal/tax summing; that's Phase 5's `OrderPricingService`, per the Master Plan). Deciding whether a dedicated Money type is warranted is explicitly Phase 5's call, made when real arithmetic exists to justify it — Phase 3 doesn't solve a problem it doesn't have.
- **Validation:** `numeric`, `min:0`, `max:99999999.99`, and a regex rejecting more than two decimal places (`^\d+(\.\d{1,2})?$`) — input that doesn't already conform is **rejected with a clear error**, not silently rounded. Silent rounding of a mistyped price is a worse failure mode than asking the admin to fix it.
- **Rounding rules:** none needed in Phase 3 — every stored price is direct admin input that already passed the two-decimal-place validation above; there is no computed/derived price yet to round.
- **Display formatting:** Laravel's `Number::currency()` helper, called with the owning `restaurant->currency_code` (Phase 2) — no new formatting service class. This is a direct, deliberate reuse of Phase 2's `currency_code` field, confirming it wasn't dead weight when Phase 2 kept it and deferred `tax_rate`/`service_charge_rate`.
- **Currency ownership:** `restaurants.currency_code` remains the single source of truth (Phase 2). No per-item currency field — not a stated requirement, and every item within one restaurant is definitionally in that restaurant's currency.
- **Price ownership:** restaurant-level by default (`menu_items.price`), with an optional per-branch override (§13). Never branch-mandatory — a single-branch restaurant never needs to think about this at all.

---

## 15. Availability & Active State

### 15.1 Who can change it

Only actors with `manage-menu` (admin, manager) — see §9.2 for why a narrower kitchen/waiter-facing permission was considered and deliberately deferred rather than built.

### 15.2 Is availability branch-specific?

Yes — via `menu_item_branch.is_available_override` (§7.3/§7.4). `is_active` is **not** branch-specific — an item is either part of the restaurant's menu concept or it isn't; that's a restaurant-level editorial decision, not an operational per-branch one. (An item being unsellable at one specific branch is expressed as *unavailable there*, not *inactive there*.)

### 15.3 Does inactive imply unavailable? Category cascade?

Yes — `is_active=false` implies the item is not orderable by definition (it isn't shown at all), independent of whatever `is_available` happens to be set to. The reverse is not true: `is_active=true` does not imply available; that's exactly the state §12.1 describes.

**Category visibility is driven only by the category's own `is_active` — never computed from its items.** A category with every item currently unavailable still renders (with all its items shown as unavailable) rather than silently vanishing. This is a deliberate, single, predictable rule: an admin who didn't touch a category's own active flag should never see it disappear as a side effect of unrelated item-level changes. (This directly informs — and is why — no `menu_category_branch` pivot was built, §13.3: there's no cascading-hide behavior for a branch pivot to drive in the first place.)

### 15.4 What happens when an item is unavailable — hidden or shown?

**Shown**, with a distinct visual indicator (§12.1) — not hidden. This is stated once here and is the single governing rule for both the admin UI's status badges and the public menu's rendering.

---

## 16. Localization

### 16.1 Locale configuration: app-level, not a new `restaurants` column (D4)

The Master Plan originally sketched `restaurants.default_locale`/`supported_locales`. Phase 2's delivered schema (deliberately trimmed to only currency/timezone) does not include them. Phase 3 resolves this gap by introducing `config('rms.locales.supported')` = `['en', 'ar']` and `config('rms.locales.default')` = `'en'` — **application-level config, not a database column** — because right now, every part of this system (Phase 0's foundation, Phase 1's auth screens, Phase 2's admin screens) is *already* bilingual at a fixed, system-wide level, not gated by any restaurant record. A per-restaurant `supported_locales` column would be redundant with, and could even contradict, the app-wide locale mechanism every other screen already depends on. If true multi-tenancy is ever activated (Master Plan roadmap item, where different restaurants might genuinely need different locale sets), that phase is the right place to promote this from config to a per-restaurant column — the same "defer until a second real data point justifies it" reasoning Phase 2 already applied to `tax_rate`.

### 16.2 Required vs. optional per field

- **Name: required in both `en` and `ar` at save time.** A menu item with no name in a language a customer might actually be viewing is a broken customer experience, not just an admin inconvenience — this is enforced by validation (§10), not left to convention.
- **Description: optional per locale.** Enhancement content; an empty description is an acceptable, non-broken state. This asymmetry is deliberate, not an oversight — it draws a clear, justified line between "critical for the item to function on the menu" and "nice to have."

### 16.3 JSON column strategy, fallback

`name` JSON not null, `description` JSON nullable — spatie/laravel-translatable, no separate translations table (per the brief's explicit "do not create translation tables unless there is a strong reason," and consistent with the Master Plan's original rationale for choosing this package). `config('translatable.fallback_locale')` set to `en`, used for **admin-side** convenience (an admin editing/listing content always sees *something*, never a blank field, even if a translation is somehow incomplete despite validation intending to prevent that).

### 16.4 Public-menu behavior: deliberately narrower than the admin fallback

For the **public** menu specifically, a missing description in the current locale is **omitted** (no paragraph rendered) rather than falling back to the other language's text. Showing English description text on an otherwise fully-Arabic customer-facing page (or vice versa) reads as broken/unprofessional in a way that an admin seeing a fallback value while editing does not. This is implemented by having `PublicMenuQueryService`/the public Blade view read `$item->getTranslations('description')[$locale] ?? null` directly (bypassing the fallback-triggering accessor), rather than reusing the same accessor the admin UI uses. Name never needs this distinction, since it's validation-guaranteed present in both locales.

### 16.5 Admin form behavior

Side-by-side (not sequential-tab, to keep both languages visible while typing) EN/AR inputs for `name` and `description`, with a visual indicator when a locale's `description` is empty (informational only — not a validation error, per §16.2).

### 16.6 RTL/LTR

Reuses Phase 0/1/2's existing direction-switching mechanism; verified (not redesigned) against the new admin category/item screens and the public menu, including price alignment (currency symbol placement differs by convention between `en` and `ar` presentations) and image/text layout mirroring.

---

## 17. Media / Image Storage

### 17.1 Reuse, not reinvention

`Domains/Menu/Services/MenuItemImageService` is the **only** place in this domain that touches images, and it delegates all actual disk I/O to Phase 0's `Shared/Services/MediaStorageService` — no controller or Action anywhere in `Domains/Menu` calls `Storage::` directly, per the brief's explicit instruction. `MenuItemImageService` owns domain-specific concerns (path convention, validation, re-encoding); `MediaStorageService` owns disk/URL mechanics.

### 17.2 Upload / replace / delete sequencing

- **Upload (create):** validate → re-encode (§17.3) → store via `MediaStorageService` → save the returned path on the new `MenuItem` row.
- **Replace (update with a new file):** validate → re-encode → **store the new file first** → update the DB row's `image_path` → **only then** delete the old file. This ordering is deliberate: storing-then-switching-then-deleting means a failure at any step before the DB update leaves the *old* image still correctly referenced (safe failure mode); deleting first would risk leaving the item imageless if the new upload subsequently failed.
- **Delete (remove without replacement):** delete the file via `MediaStorageService`, set `image_path` to `null`.
- **DB write failure after file storage:** best-effort cleanup of the just-stored orphaned file in a catch block before re-throwing/returning the validation error — file storage isn't part of a DB transaction and can't be rolled back by one, so this explicit compensating step is the correct mechanism, not `DB::transaction()` (which coordinates multiple DB writes, not a DB write plus a filesystem write).

### 17.3 Validation and re-encoding

- MIME allow-list: `jpeg`, `jpg`, `png`, `webp`. **`svg` is explicitly excluded** even though it's technically an image format — SVG can embed scripts, a direct XSS vector, and this exclusion is deliberate, not an oversight.
- Max size: 4 MB.
- **Re-encoding on upload** (via an image-processing library — Intervention Image if already available from Phase 0, verified first per D2/T06, installed only if genuinely absent): every uploaded image is decoded and re-encoded server-side (not just MIME-sniffed and stored as-is), which defeats a crafted file that smuggles a non-image payload inside image-MIME bytes — the same principle the Master Plan's overall security plan already committed to ("Secure file uploads... re-encodes via Intervention Image"). Resized to a maximum dimension (e.g. 1600px longest edge) if larger, to keep storage/bandwidth sane. **No multi-size/responsive-variant generation** (thumbnails, `srcset` sets) — one reasonably-sized stored image is sufficient for Phase 3 and avoids a genuinely more complex media pipeline that isn't justified yet.

### 17.4 Path naming and URLs

`menu-items/{restaurant_id}/{uuid}.{extension}` — a UUID filename, never the original uploaded filename (prevents path traversal and avoids leaking the original filename), scoped under `restaurant_id` for organizational clarity and easier future S3 migration. URL generation goes exclusively through `MediaStorageService`'s existing URL method — Menu never constructs a storage URL by hand.

### 17.5 Orphan file handling — accepted, documented residual risk

Because upload happens atomically within one form submission (not a separate pre-upload step), there's no intermediate "file uploaded, no item created yet" state to manage in Phase 3's flow. The one remaining edge case — a DB write failing *after* successful file storage — is handled by the best-effort cleanup in §17.2, not perfect, but sufficient for V1. Building a periodic orphan-reconciliation job now would be solving a problem with no evidence it occurs; this is explicitly deferred, not silently ignored.

### 17.6 Future S3 compatibility, no AWS SDK now

Because Menu only ever calls `MediaStorageService`, switching the underlying disk to S3 later (Master Plan roadmap) is a config change, not a Menu code change. No AWS SDK is installed and no S3 disk is activated in Phase 3, per the brief's explicit instruction.

---

## 18. Routing

`routes/domains/menu.php`, loaded exactly as `routes/domains/restaurant.php`/`qr.php` already are (Phase 2).

### 18.1 Management routes (`/admin/menu/...`, authenticated)

| Route | Method | Middleware | Name |
|---|---|---|---|
| `/admin/menu/categories` | GET | `permission:view-menu` | `menu.categories.index` |
| `/admin/menu/categories/create` | GET | `permission:manage-menu` | `menu.categories.create` |
| `/admin/menu/categories` | POST | `permission:manage-menu` | `menu.categories.store` |
| `/admin/menu/categories/{category}/edit` | GET | `permission:manage-menu` | `menu.categories.edit` |
| `/admin/menu/categories/{category}` | PATCH | `permission:manage-menu` | `menu.categories.update` |
| `/admin/menu/categories/{category}` | DELETE | `permission:manage-menu` | `menu.categories.destroy` |
| `/admin/menu/categories/{category}/activate` | POST | `permission:manage-menu` | `menu.categories.activate` |
| `/admin/menu/categories/{category}/deactivate` | POST | `permission:manage-menu` | `menu.categories.deactivate` |
| `/admin/menu/categories/{category}/move-up` | POST | `permission:manage-menu` | `menu.categories.move-up` |
| `/admin/menu/categories/{category}/move-down` | POST | `permission:manage-menu` | `menu.categories.move-down` |
| `/admin/menu/items` | GET | `permission:view-menu` | `menu.items.index` |
| `/admin/menu/items/create` | GET | `permission:manage-menu` | `menu.items.create` |
| `/admin/menu/items` | POST | `permission:manage-menu` | `menu.items.store` |
| `/admin/menu/items/{item}/edit` | GET | `permission:manage-menu` | `menu.items.edit` |
| `/admin/menu/items/{item}` | PATCH | `permission:manage-menu` | `menu.items.update` |
| `/admin/menu/items/{item}` | DELETE | `permission:manage-menu` | `menu.items.destroy` |
| `/admin/menu/items/{item}/activate` | POST | `permission:manage-menu` | `menu.items.activate` |
| `/admin/menu/items/{item}/deactivate` | POST | `permission:manage-menu` | `menu.items.deactivate` |
| `/admin/menu/items/{item}/available` | POST | `permission:manage-menu` | `menu.items.available` |
| `/admin/menu/items/{item}/unavailable` | POST | `permission:manage-menu` | `menu.items.unavailable` |
| `/admin/menu/items/{item}/move-up` | POST | `permission:manage-menu` | `menu.items.move-up` |
| `/admin/menu/items/{item}/move-down` | POST | `permission:manage-menu` | `menu.items.move-down` |
| `/admin/menu/items/{item}/image` | DELETE | `permission:manage-menu` | `menu.items.image.destroy` |

All inside the same authenticated route group Phase 1/2 established.

### 18.2 Public route (`/menu/...`, unauthenticated)

| Route | Method | Middleware | Name |
|---|---|---|---|
| `/menu/{branch}` | GET | none beyond the app's default web-group throttling | `menu.public` |

**Deliberately a plain numeric `{branch}` ID, not a token.** Unlike Phase 2's `/t/{token}`, this route has no unguessability requirement — a public menu is *meant* to be discoverable and shareable (a restaurant might even want `/menu/1` to be easy to find), unlike a table's QR identity, whose security concern is specifically about impersonating an *ordering context tied to one physical table*. No dedicated rate limiter is added beyond whatever baseline exists for public web routes — there's no enumeration/security concern here, only the same generic-load concern any public page has.

**This is a foundation/preview route, not necessarily the final customer-facing URL (§8.3/§13 of the brief, "compatible with future QR session context").** `PublicMenuController@show` calls `PublicMenuQueryService::forBranch()` directly. Phase 4, once customer QR sessions exist, will most likely reach the *same* rendering logic through its own session-scoped controller rather than redirecting to this URL — the reuse boundary is the **service method**, not this specific route. This route remains useful in its own right (direct testing, sharing a menu link, a fallback if a customer's session expires mid-browse) even after Phase 4 ships.

**No order routes exist anywhere in this file** — confirmed by their absence, not by testing that they 404 for a route that was never defined.

---

## 19. Blade / Bootstrap 5 UI

```
resources/views/admin/menu/
├── categories/
│   ├── index.blade.php       (list, move-up/down controls, activate/deactivate, delete)
│   ├── create.blade.php
│   └── edit.blade.php
└── items/
    ├── index.blade.php        (list, filterable by category, same controls as categories, availability badge)
    ├── create.blade.php
    └── edit.blade.php         (includes the image upload/preview/remove panel, §17, and the
                                 per-branch override rows, §13, one row per branch with
                                 price_override/is_available_override inputs, empty = "no override")

resources/views/menu/
└── public.blade.php            (read-only, category-grouped, locale-aware, mobile-first)
```

Phase 1's `layouts/app.blade.php` nav gains a "Menu" link, gated by `@can('view-menu')`, exactly following Phase 2's nav-extension pattern — no structural layout change.

Standard conventions carried forward: `@csrf`, `@error` validation display, Bootstrap 5 form/table classes, confirmation dialogs for delete/deactivate (§20), empty-state messaging when a category/item list has no rows yet, success flash messages after mutations, availability/active status badges using Bootstrap's badge component with distinct colors for active/inactive/unavailable.

---

## 20. Vanilla JavaScript

### 20.1 Reordering: up/down buttons, not drag-and-drop — considered and rejected

The brief frames drag-and-drop as one *possible* implementation ("If drag-and-drop is implemented, define...") and separately instructs "keep the design simple." Full drag-and-drop was considered and **rejected** in favor of simple up/down buttons (§11.4/§12.3's `Move*Action`s) for three concrete reasons:

1. **Accessibility:** drag-and-drop interfaces are notoriously difficult for keyboard-only and screen-reader users; up/down buttons work identically for everyone.
2. **Mobile/touch:** native HTML5 Drag-and-Drop has weak, inconsistent touch support without a polyfill or a third-party library — and this project's "Vanilla JavaScript only" constraint means no drag-and-drop library is available to paper over that.
3. **Simplicity of the underlying operation:** an adjacent swap (§7.4/§11.4) is a trivially simple, always-consistent, always-correct-under-concurrency operation. A bulk drag-and-drop reorder would need to submit and validate an entire ordered array, handle a "someone else reordered since you loaded the page" collision case, and justify a more complex transaction — none of which a simple swap needs.

Each row's up/down buttons work as plain form-POSTs by default (functional with JavaScript disabled); a small progressive-enhancement script intercepts the click to submit via `fetch()` and re-render the row order in place, avoiding a full page reload for the common case, without changing the underlying server contract at all.

### 20.2 Other JS usage

- **Image preview:** on file selection, render a local preview (`URL.createObjectURL`) before upload — pure client-side convenience, no validation authority (the server-side rules in §10/§17.3 are the actual authority).
- **Confirmation dialogs:** native `confirm()` (or a small Bootstrap modal, consistent with whatever Phase 1/2 already established) for delete/deactivate actions.
- **Branch-override rows:** a small script toggles the price/availability override inputs' enabled state based on a per-row "override this branch?" checkbox, purely for UI clarity — the server still accepts/ignores empty override fields correctly regardless of this checkbox's state (§10).

No client-side state management, no build-step framework, no third-party JS library — consistent with the brief's explicit constraint.

---

## 21. Seeders & Factories

### 21.1 Factories

`MenuCategoryFactory` (states: `active`, `inactive`), `MenuItemFactory` (states: `active`, `inactive`, `available`, `unavailable`), both generating valid bilingual `name`/`description` content (not empty-string placeholders, so translation-dependent tests are meaningful) and respecting the FK relationships they're created under (`->for($category)`, etc.).

### 21.2 `DemoMenuSeeder` — optional, dev-only

Categories per the brief's own examples (Appetizers, Main Courses, Burgers, Pizza, Desserts, Drinks), each with a handful of realistic EN/AR-translated items and sane prices. Looks up the existing restaurant (`Restaurant::firstOrFail()`, does not create its own — respects Phase 2's `RestaurantSeeder`) and, if any branches exist, seeds a small number of illustrative `menu_item_branch` override rows (e.g., one item marked unavailable at one branch) purely to make the branch-override UI demonstrable in local development. Explicitly excluded from the default `DatabaseSeeder` chain, following the exact precedent Phase 2 set with `DemoBranchTableSeeder` — a required-vs-demo-data distinction, not a blanket "seed everything" habit.

**Dependency ordering, explicit:** `RestaurantSeeder` (Phase 2) → optionally `DemoBranchTableSeeder` (Phase 2) → `DemoMenuSeeder` (Phase 3). No required Phase 3 seeder exists — unlike `RestaurantSeeder`, nothing about the menu domain needs to exist for the application to function; an empty menu is a valid, normal state for a freshly-provisioned restaurant.

---

## 22. Events / Listeners

**Zero new events are created in Phase 3.** This is the same rigor Phase 2 applied when it rejected `BranchCreated`/`TableCreated` (while still keeping the one genuinely-justified `TableQrRegenerated`) — reapplied here even more conservatively, because Phase 3 has no candidate that clears the bar at all:

| Candidate | Verdict | Why |
|---|---|---|
| `MenuItemCreated`/`MenuCategoryCreated` | **Rejected** | Routine CRUD, no current consumer — same reasoning as Phase 2's rejected `BranchCreated`/`TableCreated` |
| `MenuItemUpdated`/`MenuCategoryUpdated` | **Rejected** | Same — routine field-level edits, no differentiated urgency, no listener |
| `MenuItemAvailabilityChanged` | **Rejected for now, with a named trigger for reconsideration** | The Master Plan originally named this event for two purposes: invalidating a cache, and flagging active orders/kitchen board. Phase 3 builds **no caching layer** (§24 — no evidence of a performance problem yet) and **no Orders/Kitchen domain exists yet** to flag. Both of this event's original justifications are currently absent. The natural trigger to revisit this: the day a cache is added for the public menu, or the day Phase 5/6 need to react to an item going unavailable mid-service — at that point, this is the correct, obvious event to add, with a real listener behind it immediately. |

No listener classes are created in this phase.

---

## 23. Testing Strategy

Pest, following Phase 1/2's conventions exactly (test database strategy, factory usage, dataset-driven Policy tests).

### 23.1 Unit tests (`tests/Unit/Domains/Menu/`)

- `MenuItemPolicyTest`, `MenuCategoryPolicyTest` — every method, same-restaurant/cross-restaurant, as Pest datasets.
- `MenuItem` effective-value resolution (§7.4) — with no override, with a price-only override, with an availability-only override, with both, across multiple branches.
- `DeleteMenuCategoryAction` — the zero-items guard, both the allowed and blocked paths.
- `MoveMenuCategoryAction`/`MoveMenuItemAction` — correct swap behavior at the top/bottom boundary of a list (no crash when moving the first item up or the last item down).
- DTO round-trip tests for `MenuCategoryDTO`/`MenuItemDTO`.

### 23.2 Feature tests (`tests/Feature/Domains/Menu/`)

- **Authorization:** `view-menu` roles can list; roles without it get 403; `manage-menu` roles can mutate; roles with only `view-menu` get 403 on every mutation route.
- **Categories:** create/update/delete/move/activate/deactivate; deleting a category with items is blocked with a clear error; deleting an empty category succeeds; validation rejects missing EN or AR name.
- **Items:** create/update/delete/toggle-active/toggle-availability/move; validation rejects a category from a different restaurant (the custom rule from §10); price validation rejects negative, more-than-2-decimals, and non-numeric input.
- **Image upload:** valid image accepted and stored via the abstraction (asserted via a fake disk, not a real filesystem write); oversized/wrong-MIME/SVG rejected; replacing an image deletes the old file and keeps the new one; removing an image without replacement clears `image_path` and deletes the file.
- **Branch-specific behavior:** an item with no override shows the restaurant-level price/availability at every branch; an item with a branch override shows the overridden value only at that branch, unaffected at others; toggling the restaurant-level `is_available` does not affect a branch that has its own explicit override.
- **Localization:** switching locale changes rendered name/description on both the admin listing and the public menu without altering underlying data; missing description in one locale is omitted on the public menu, not cross-language-fallback-filled (§16.4), while the admin listing does show the fallback.
- **Public menu:** correct grouping/ordering; inactive items never appear; active-but-unavailable items appear with the unavailable indicator; a category with zero non-deleted, non-hidden items still renders if `is_active` (per §15.3); an unknown branch ID 404s.
- **Query behavior:** an explicit test asserting the public menu page executes a bounded, small number of queries regardless of how many categories/items exist (a concrete N+1 regression guard, not just a manual check) — per §20 of the brief's explicit requirement.

### 23.3 Coverage goals

`MenuItem`'s effective-value resolution, both Policies, `DeleteMenuCategoryAction`'s guard: 100% of branching logic. Overall Phase 3 code: ≥ 85%, consistent with the Master Plan's targets and Phase 1/2's own bars.

---

## 24. Performance Considerations

### 24.1 No caching layer in Phase 3 (D6)

Caching is explicitly optional per the brief and must be justified — it isn't, yet. V1's realistic traffic (a single or few-branch restaurant) is well within what a properly-indexed, eager-loaded query handles directly. Introducing a cache now means also building correct invalidation for a problem that doesn't exist yet; §22 already names the exact event (`MenuItemAvailabilityChanged`) that would become the natural invalidation hook if and when real traffic data justifies adding one. Redis is not introduced, and is not made mandatory anywhere in this phase, per the brief's explicit instruction.

### 24.2 N+1 prevention

`PublicMenuQueryService::forBranch()` eager-loads in one shaped query set: categories (`active`, ordered) with their items (`active`, ordered) — one query each via standard eager loading, not one query per category. Branch-override data is eager-loaded as a **filtered** relationship (`->with(['branchOverrides' => fn ($q) => $q->where('branch_id', $branchId)])`) — one additional query for *all* relevant override rows across every item, never one query per item. This is asserted directly by a test (§23.2), not left as an unverified claim.

### 24.3 Translation access

Because `spatie/laravel-translatable` stores translations as JSON on the row itself (no separate translations table, §16.3), there is **no additional join or query** to resolve a name/description in any locale — a real performance advantage of the chosen localization strategy worth noting explicitly, not just an implementation detail.

### 24.4 Indexes

`menu_categories(restaurant_id, is_active, sort_order)`, `menu_items(menu_category_id, is_active, is_available, sort_order)`, `menu_items(restaurant_id)`, `menu_item_branch(menu_item_id, branch_id)` unique (doubles as the lookup index), `menu_item_branch(branch_id)`. No speculative indexes beyond what the actual query shapes in §24.2 require.

No CQRS, no separate read database — never considered beyond confirming they're out of scope, per the brief.

---

## 25. Security

| Concern | Implementation |
|---|---|
| Authorization | `MenuCategoryPolicy`/`MenuItemPolicy` are the sole decision points; every management route Policy-gated via `permission:` middleware + the Policy's own scope check; public menu route requires no permission (intentionally read-only, no sensitive data) |
| CSRF | Laravel's default `VerifyCsrfToken` remains enabled; all admin forms use `@csrf` |
| Form Request validation | Every mutating endpoint, per §10 — no unvalidated input reaches an Action |
| Mass assignment | Explicit `$fillable` on `MenuCategory`/`MenuItem`; `image_path` is **excluded** from any Form-Request-reachable mass assignment — it is set only inside `MenuItemImageService`'s coordinated flow (§17.2), never via a generic `Model::create($request->validated())` |
| File MIME validation | Allow-list, `svg` explicitly excluded (§17.3) |
| File size limits | 4 MB max |
| Safe filenames | UUID, never the original uploaded filename (§17.4) |
| Path traversal prevention | Path is always server-constructed (`menu-items/{restaurant_id}/{uuid}.{ext}`), never built from user-supplied input |
| Safe image replacement/deletion | Store-new-before-delete-old sequencing (§17.2), preventing an imageless item on partial failure |
| Output escaping | Blade's default `{{ }}` auto-escaping for all translated content — translatable strings are still plain strings once resolved, escaped identically to any other Blade output; no `{!! !!}` is used anywhere in this domain |
| Protected management routes | `permission:` middleware on every `/admin/menu/*` route (§18.1); the public `/menu/{branch}` route is intentionally unauthenticated, since it exposes nothing beyond what the restaurant already intends to be public |
| Re-encoding on upload | Defeats crafted-file payloads hiding inside image-MIME bytes (§17.3) — not just a MIME/extension check |

Phase 3 does not implement the full future Security Hardening phase (rate-limiting policy review, CSP headers, comprehensive audit logging) — those remain Phase 11 scope, per the Master Plan, exactly as Phase 1/2 already scoped their own security sections.

---

## 26. Static Analysis / Code Quality

Same standard as Phase 0/1/2, verified rather than re-established:

```bash
./vendor/bin/pint
./vendor/bin/phpstan analyse   # only if configured in Phase 0
./vendor/bin/pest
npm run build
```

PSR-12, explicit return types, constructor injection, small focused classes, no unnecessary abstractions — no new tooling introduced in Phase 3.

---

## 27. Ordered Implementation Tasks

**Rollback philosophy (applies to every task below, unchanged from Phase 2):** every Phase 3 migration is purely additive (new tables only — no existing table is altered in this phase, unlike Phase 2's `users` touch). Each migration's `down()` drops only what it added. If a task fails partway, roll back only that task's own migration/change and retry — never a broader reset. No task performs a destructive Git operation.

**P3‑T01 — Audit Phase 0–2 & Git safety check**
- *Purpose:* Establish real ground truth (§3) before any change.
- *Dependencies:* none.
- *Files to create:* none.
- *Files to modify:* none.
- *Files to keep untouched:* everything (read-only task).
- *Database changes:* none.
- *Implementation details:* Run every check in §3's table; `git status`/`git branch`/`git log -n 5`.
- *Authorization:* N/A.
- *Validation:* audit findings documented against §3/§4.
- *Tests:* none.
- *Verification:* manual review of audit notes.
- *Expected result:* Confirmed, current ground truth.
- *Rollback notes:* N/A — read-only.

**P3‑T02 — Verify PHP/Composer/Node state**
- *Purpose:* Confirm the runtime hasn't drifted since Phase 2.
- *Dependencies:* P3‑T01.
- *Files to create/modify:* none.
- *Files to keep untouched:* everything.
- *Database changes:* none.
- *Implementation details:* `php -v`, `composer -V`, `node -v`, `npm -v`, `composer validate`.
- *Authorization:* N/A.
- *Validation:* versions match the PHP 8.2+/Laravel 12 baseline.
- *Tests:* none.
- *Verification:* command output review.
- *Expected result:* Confirmed compatible runtime.
- *Rollback notes:* N/A.

**P3‑T03 — Verify Phase 1 RBAC actual implementation**
- *Purpose:* Confirm `view-menu`/`manage-menu` are seeded and correctly assigned (§5) before building against them.
- *Dependencies:* P3‑T01.
- *Files to create/modify:* none.
- *Files to keep untouched:* `RolePermissionSeeder.php` and every Phase 1 Auth file (§5 — zero touches in Phase 3).
- *Database changes:* none.
- *Implementation details:* `Permission::pluck('name')` includes both; `Role::findByName('manager')->permissions->pluck('name')` includes both; `Role::findByName('waiter')->permissions->pluck('name')` includes only `view-menu`.
- *Authorization:* N/A.
- *Validation:* matches Phase 1's documented matrix exactly.
- *Tests:* none (verification only).
- *Verification:* tinker session output.
- *Expected result:* Confirmed integration surface, zero surprises.
- *Rollback notes:* N/A.

**P3‑T04 — Verify Phase 2 Restaurant/Branch/Table actual implementation**
- *Purpose:* Confirm the scoping pattern and `currency_code` exist as assumed (§5).
- *Dependencies:* P3‑T01.
- *Files to create/modify:* none.
- *Files to keep untouched:* everything in `Domains/Restaurant`.
- *Database changes:* none.
- *Implementation details:* inspect `RestaurantPolicy`/`BranchPolicy` for the exact scoping shape to copy; confirm `restaurants.currency_code` column exists; confirm `MediaStorageService`'s real method signatures (D2).
- *Authorization:* N/A.
- *Validation:* documented match/mismatch against §5's assumptions.
- *Tests:* none.
- *Verification:* code inspection.
- *Expected result:* No Phase 3 Policy/pricing/image code is written against an unverified assumption.
- *Rollback notes:* N/A.

**P3‑T05 — Document any deviations found**
- *Purpose:* No silent redesign.
- *Dependencies:* P3‑T02–T04.
- *Files to create:* a short deviation note (documentation only).
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* for each divergence, record expected/found/compatible-or-not/proposed change awaiting approval.
- *Authorization:* N/A.
- *Validation:* every divergence has a written disposition.
- *Tests:* none.
- *Verification:* review note.
- *Expected result:* Zero silent architecture changes.
- *Rollback notes:* N/A.

**P3‑T06 — Verify/install image-processing library**
- *Purpose:* §17.3, D2.
- *Dependencies:* P3‑T04.
- *Files to create:* none (unless installing).
- *Files to modify:* `composer.json`/`.lock` only if genuinely absent.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* confirm whether Phase 0 already included Intervention Image (or equivalent) inside `MediaStorageService`; install only if absent.
- *Authorization:* N/A.
- *Validation:* `composer show intervention/image` (or equivalent) succeeds either way (pre-existing or newly installed).
- *Tests:* none.
- *Verification:* composer output.
- *Expected result:* Re-encoding capability confirmed available.
- *Rollback notes:* `composer remove` if installed and later found incompatible; nothing yet depends on it.

**P3‑T07 — Add `rms.locales` config**
- *Purpose:* §16.1.
- *Dependencies:* P3‑T04.
- *Files to create:* none.
- *Files to modify:* `config/rms.php` (additive keys only).
- *Files to keep untouched:* everything else in the file.
- *Database changes:* none.
- *Implementation details:* `locales.supported = ['en','ar']`, `locales.default = 'en'`; set `config/translatable.php`'s fallback locale to match.
- *Authorization:* N/A.
- *Validation:* `config('rms.locales.supported')` resolves correctly.
- *Tests:* none.
- *Verification:* tinker check.
- *Expected result:* Locale configuration available to every subsequent task.
- *Rollback notes:* Revert the additive config keys; nothing else depends on them yet.

**P3‑T08 — Create `menu_categories` migration**
- *Purpose:* §7.1.
- *Dependencies:* P3‑T04.
- *Files to create:* one migration.
- *Files to modify:* none.
- *Files to keep untouched:* `restaurants` migration and every other existing table.
- *Database changes:* new table.
- *Implementation details:* columns exactly per §7.1; `SoftDeletes`; FK `RESTRICT`.
- *Authorization:* N/A.
- *Validation:* `php artisan migrate` succeeds; schema matches §7.1.
- *Tests:* none yet (covered in T29).
- *Verification:* `php artisan migrate:status`.
- *Expected result:* Table ready.
- *Rollback notes:* `php artisan migrate:rollback --step=1` — safe, nothing yet depends on this table.

**P3‑T09 — Create `menu_items` migration**
- *Purpose:* §7.2.
- *Dependencies:* P3‑T08.
- *Files to create:* one migration.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* new table.
- *Implementation details:* columns per §7.2; both FKs `RESTRICT`; `SoftDeletes`.
- *Authorization:* N/A.
- *Validation:* schema matches §7.2; FK constraints verified via attempted invalid inserts.
- *Tests:* none yet.
- *Verification:* `migrate:status`.
- *Expected result:* Table ready.
- *Rollback notes:* roll back this migration only.

**P3‑T10 — Create `menu_item_branch` migration**
- *Purpose:* §7.3.
- *Dependencies:* P3‑T09, and Phase 2's `branches` table (already present).
- *Files to create:* one migration.
- *Files to modify:* none.
- *Files to keep untouched:* `branches` table structure itself (referenced, not altered).
- *Database changes:* new table.
- *Implementation details:* columns per §7.3; both FKs `CASCADE` (§7.3's explicit justification); `UNIQUE(menu_item_id, branch_id)`.
- *Authorization:* N/A.
- *Validation:* duplicate (item, branch) insert rejected at the DB level.
- *Tests:* none yet.
- *Verification:* `migrate:status`.
- *Expected result:* Table ready.
- *Rollback notes:* roll back this migration only.

**P3‑T11 — Create Eloquent models**
- *Purpose:* §8, §12.1/§7.4.
- *Dependencies:* P3‑T08–T10.
- *Files to create:* `MenuCategory.php`, `MenuItem.php`.
- *Files to modify:* none.
- *Files to keep untouched:* `Restaurant.php`, `Branch.php` (referenced via relationships, not modified).
- *Database changes:* none.
- *Implementation details:* `HasTranslations` on both (`name`, `description`); explicit `$fillable` excluding `image_path`; relationships (`MenuCategory hasMany MenuItem`, `MenuItem belongsTo MenuCategory`, `MenuItem belongsToMany Branch` through `menu_item_branch` or a direct `hasMany` to a thin pivot accessor — whichever the actual Eloquent relationship style fits the sparse-override query pattern best); `effectivePrice()`/`isAvailableFor()` methods implementing §7.4's logic exactly once.
- *Authorization:* N/A (models don't authorize).
- *Validation:* relationships traverse correctly in tinker; mass-assignment of `image_path` via a generic `create()` confirmed blocked.
- *Tests:* the effective-value unit tests (§23.1) are written against this task's output.
- *Verification:* tinker.
- *Expected result:* Models ready for the rest of the domain.
- *Rollback notes:* independent files, safe to delete/redo without touching migrations.

**P3‑T12 — Build `MenuCategoryDTO`, `MenuItemDTO`**
- *Purpose:* consistent with the DTO precedent in Phase 1/2.
- *Dependencies:* P3‑T11.
- *Files to create:* two DTO files.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* readonly properties matching each model's fillable shape; `fromArray()`/`toArray()` per the existing `Shared/DTOs/BaseDTO` convention if established.
- *Authorization:* N/A.
- *Validation:* unit round-trip tests.
- *Tests:* covered in T29.
- *Verification:* unit test run.
- *Expected result:* Typed contracts ready for the Actions.
- *Rollback notes:* independent files.

**P3‑T13 — Build `MenuCategoryPolicy`, `MenuItemPolicy`**
- *Purpose:* §9.3.
- *Dependencies:* P3‑T11.
- *Files to create:* two Policy files.
- *Files to modify:* none.
- *Files to keep untouched:* `UserPolicy`, `RestaurantPolicy`, `BranchPolicy`, `TablePolicy` (pattern copied, not imported/modified).
- *Database changes:* none.
- *Implementation details:* exactly the methods/rules in §9.3.
- *Authorization:* this task builds the authorization surface itself.
- *Validation:* the Policy dataset tests (§23.1).
- *Tests:* written alongside this task.
- *Verification:* `./vendor/bin/pest --filter=Policy`.
- *Expected result:* Authorization surface complete.
- *Rollback notes:* independent files.

**P3‑T14 — Build `MenuServiceProvider`; register in the domain aggregator**
- *Purpose:* §8.
- *Dependencies:* P3‑T13.
- *Files to create:* `Domains/Menu/Providers/MenuServiceProvider.php`.
- *Files to modify:* `DomainServiceProvider.php` (additive registration line).
- *Files to keep untouched:* every other domain's provider registration.
- *Database changes:* none.
- *Implementation details:* registers both Policies against their models; nothing else to bind (no repositories, §8.2).
- *Authorization:* N/A.
- *Validation:* `Gate::forUser($manager)->allows('update', $category)` resolves correctly.
- *Tests:* covered by T13's Policy tests once wired.
- *Verification:* tinker.
- *Expected result:* Policies wired into the container.
- *Rollback notes:* revert the registration line and delete the provider independently of models/migrations.

**P3‑T15 — Build `MenuItemImageService`**
- *Purpose:* §17.
- *Dependencies:* P3‑T06, P3‑T11.
- *Files to create:* `Domains/Menu/Services/MenuItemImageService.php`.
- *Files to modify:* none.
- *Files to keep untouched:* `Shared/Services/MediaStorageService.php` (consumed, not modified — if it's missing a method Phase 3 needs, that's a documented Phase 0 gap per T05, not something Phase 3 patches silently).
- *Database changes:* none.
- *Implementation details:* upload/replace/delete sequencing exactly per §17.2; re-encoding + resize per §17.3; UUID path naming per §17.4.
- *Authorization:* N/A (called only from already-authorized Actions).
- *Validation:* the image-upload feature tests (§23.2), using a faked disk.
- *Tests:* written alongside/after this task.
- *Verification:* `./vendor/bin/pest --filter=Image`.
- *Expected result:* Working, safe image handling, fully behind the abstraction.
- *Rollback notes:* independent file; no persisted state to clean up if reverted before any real upload occurs.

**P3‑T16 — Build `PublicMenuQueryService`**
- *Purpose:* §8.3, §24.2.
- *Dependencies:* P3‑T11.
- *Files to create:* `Domains/Menu/Services/PublicMenuQueryService.php`.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* `forBranch(Branch $branch, string $locale): Collection`, eager-loading categories→items→filtered branch overrides exactly per §24.2, filtering `is_active` at both levels and computing effective availability via the model methods from T11.
- *Authorization:* N/A (public data by design).
- *Validation:* the N+1 regression test (§23.2) and the public-menu feature tests.
- *Tests:* written alongside/after this task.
- *Verification:* `./vendor/bin/pest --filter=PublicMenu`.
- *Expected result:* The single, reusable rendering-data source for both Phase 3's own public route and Phase 4's future QR-session flow.
- *Rollback notes:* independent file.

**P3‑T17 — Build Form Requests**
- *Purpose:* §10.
- *Dependencies:* P3‑T13.
- *Files to create:* `StoreMenuCategoryRequest.php`, `UpdateMenuCategoryRequest.php`, `StoreMenuItemRequest.php`, `UpdateMenuItemRequest.php`.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* `authorize()` per Policy; `rules()` exactly per §10, including the custom cross-restaurant category-ownership rule.
- *Authorization:* delegated to Policies (T13).
- *Validation:* invalid payloads correctly rejected with 422 and field-level messages.
- *Tests:* covered in T30.
- *Verification:* manual + automated validation tests.
- *Expected result:* No unvalidated input reaches an Action.
- *Rollback notes:* independent files.

**P3‑T18 — Build category Actions**
- *Purpose:* §11.4.
- *Dependencies:* P3‑T12, P3‑T17.
- *Files to create:* `CreateMenuCategoryAction.php`, `UpdateMenuCategoryAction.php`, `DeleteMenuCategoryAction.php`, `MoveMenuCategoryAction.php`.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* exactly per §11.4, including the zero-items delete guard and the transactional swap in `MoveMenuCategoryAction`.
- *Authorization:* re-verified defensively inside each Action per the project's three-layer model.
- *Validation:* the category feature tests (§23.2).
- *Tests:* written alongside/after this task.
- *Verification:* `./vendor/bin/pest --filter=Category`.
- *Expected result:* Category business logic complete.
- *Rollback notes:* independent files, no schema impact.

**P3‑T19 — Build item Actions**
- *Purpose:* §12.3.
- *Dependencies:* P3‑T12, P3‑T15, P3‑T17.
- *Files to create:* `CreateMenuItemAction.php`, `UpdateMenuItemAction.php`, `DeleteMenuItemAction.php`, `ToggleMenuItemActiveAction.php`, `ToggleMenuItemAvailabilityAction.php`, `MoveMenuItemAction.php`.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* exactly per §12.3, including image coordination via T15 and the category-scoped transactional swap in `MoveMenuItemAction`.
- *Authorization:* re-verified defensively inside each Action.
- *Validation:* the item feature tests (§23.2).
- *Tests:* written alongside/after this task.
- *Verification:* `./vendor/bin/pest --filter=Item`.
- *Expected result:* Item business logic complete.
- *Rollback notes:* independent files.

**P3‑T20 — Build Controllers**
- *Purpose:* §8.4.
- *Dependencies:* P3‑T17, P3‑T18, P3‑T19, P3‑T16.
- *Files to create:* `MenuCategoryController.php`, `MenuItemController.php`, `PublicMenuController.php`.
- *Files to modify:* none.
- *Files to keep untouched:* every other domain's controllers.
- *Database changes:* none.
- *Implementation details:* thin, one Action (or, for the public controller, one service call) per method.
- *Authorization:* delegated entirely to Form Requests/Policies; controllers contain none directly.
- *Validation:* code review confirms no inline business logic.
- *Tests:* covered by the feature tests hitting these routes.
- *Verification:* code review + feature test pass.
- *Expected result:* HTTP layer complete.
- *Rollback notes:* independent files.

**P3‑T21 — Configure routes**
- *Purpose:* §18.
- *Dependencies:* P3‑T20.
- *Files to create:* `routes/domains/menu.php`.
- *Files to modify:* `routes/web.php` (one additive `require` line, matching the existing pattern).
- *Files to keep untouched:* `routes/domains/auth.php`, `restaurant.php`, `qr.php`.
- *Database changes:* none.
- *Implementation details:* exactly the two route tables in §18.
- *Authorization:* enforced via the `permission:` middleware entries shown in §18.1.
- *Validation:* `php artisan route:list --path=admin/menu` and `--path=menu` match §18 exactly.
- *Tests:* covered by feature tests exercising every named route.
- *Verification:* `route:list`.
- *Expected result:* Complete, correctly guarded route surface.
- *Rollback notes:* route file can be emptied/reverted without touching any other layer; the one additive `require` line in `web.php` can be removed independently.

**P3‑T22 — Build admin Blade views**
- *Purpose:* §19.
- *Dependencies:* P3‑T21.
- *Files to create:* views listed in §19 (categories: index/create/edit; items: index/create/edit).
- *Files to modify:* none.
- *Files to keep untouched:* every other domain's views.
- *Database changes:* none.
- *Implementation details:* Bootstrap 5, CSRF, validation display, confirmation dialogs, image preview, branch-override rows on the item edit form.
- *Authorization:* `@can` used for UI convenience only, matching Phase 1/2's established convention.
- *Validation:* manual smoke test of every screen as `admin`, `manager`, and `waiter` (waiter should see the list read-only, per `view-menu`-only access).
- *Tests:* the feature tests in T30 exercise these views' underlying routes.
- *Verification:* manual smoke test.
- *Expected result:* Functional management UI.
- *Rollback notes:* independent files.

**P3‑T23 — Build public menu Blade view**
- *Purpose:* §19.
- *Dependencies:* P3‑T16, P3‑T21.
- *Files to create:* `resources/views/menu/public.blade.php`.
- *Files to modify:* none.
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* category-grouped, correctly sorted, mobile-first, no order/cart affordances anywhere.
- *Authorization:* none — public by design.
- *Validation:* manual check of active/available/unavailable rendering across both locales.
- *Tests:* covered by T30's public-menu feature tests.
- *Verification:* manual + automated.
- *Expected result:* Working, read-only public menu.
- *Rollback notes:* independent file.

**P3‑T24 — Extend authenticated layout nav**
- *Purpose:* §19.
- *Dependencies:* P3‑T22.
- *Files to create:* none.
- *Files to modify:* `layouts/app.blade.php` (one additive, permission-gated nav link).
- *Files to keep untouched:* the rest of the layout structure.
- *Database changes:* none.
- *Implementation details:* `@can('view-menu')`-gated "Menu" link.
- *Authorization:* UI-level convenience only.
- *Validation:* nav item appears/disappears correctly per role in manual testing.
- *Tests:* none dedicated (covered incidentally by feature tests hitting the routes it links to).
- *Verification:* manual.
- *Expected result:* Discoverable UI without touching Phase 1's layout structure.
- *Rollback notes:* revert the specific nav line if needed.

**P3‑T25 — Vanilla JS: reorder, image preview, confirmations, override toggling**
- *Purpose:* §20.
- *Dependencies:* P3‑T22.
- *Files to create:* a small `resources/js/menu.js` (or equivalent existing convention from Phase 0/1/2).
- *Files to modify:* Vite entry point if one aggregates domain scripts (matching existing convention).
- *Files to keep untouched:* every other domain's JS.
- *Database changes:* none.
- *Implementation details:* progressive-enhancement `fetch()` for move-up/down (§20.1), image preview, confirmation dialogs, branch-override row enable/disable toggling (§20.2).
- *Authorization:* N/A (client-side convenience only; server remains authoritative).
- *Validation:* manual interaction testing; move-up/down still functions correctly with JS disabled (plain form POST fallback).
- *Tests:* none automated for JS itself (out of scope for Pest); the server-side behavior it calls is fully covered by feature tests.
- *Verification:* manual.
- *Expected result:* Smooth admin UX without a framework dependency.
- *Rollback notes:* independent file; server-side routes function correctly without it.

**P3‑T26 — Localization pass**
- *Purpose:* §16.
- *Dependencies:* P3‑T22, P3‑T23.
- *Files to create:* none.
- *Files to modify:* `lang/en/*`, `lang/ar/*` (additive keys).
- *Files to keep untouched:* existing Phase 1/2 translation keys.
- *Database changes:* none.
- *Implementation details:* translate every string introduced by this phase.
- *Authorization:* N/A.
- *Validation:* manual check of both locales, including RTL rendering on the new screens.
- *Tests:* covered incidentally by the localization feature tests (§23.2).
- *Verification:* manual + automated.
- *Expected result:* Fully bilingual Phase 3 UI.
- *Rollback notes:* additive keys only.

**P3‑T27 — Build factories**
- *Purpose:* §21.1.
- *Dependencies:* P3‑T11.
- *Files to create:* `MenuCategoryFactory.php`, `MenuItemFactory.php`.
- *Files to modify:* none.
- *Files to keep untouched:* Phase 1/2 factories.
- *Database changes:* none.
- *Implementation details:* states per §21.1; realistic bilingual content, not empty placeholders.
- *Authorization:* N/A.
- *Validation:* factories produce valid, relationship-respecting records in a quick tinker/test run.
- *Tests:* used by every subsequent test task.
- *Verification:* tinker.
- *Expected result:* Test data ready.
- *Rollback notes:* independent files.

**P3‑T28 — Build `DemoMenuSeeder`**
- *Purpose:* §21.2.
- *Dependencies:* P3‑T27, Phase 2's `RestaurantSeeder`.
- *Files to create:* `database/seeders/DemoMenuSeeder.php`.
- *Files to modify:* none (explicitly **not** added to `DatabaseSeeder`'s default chain).
- *Files to keep untouched:* `RestaurantSeeder.php`, `DemoBranchTableSeeder.php`.
- *Database changes:* seed data only, dev-run.
- *Implementation details:* looks up the existing restaurant, does not create its own; seeds a handful of illustrative categories/items and, if branches exist, a small number of override rows.
- *Authorization:* N/A.
- *Validation:* running it against a Phase 2-seeded database produces a coherent demo menu, no duplicates on re-run.
- *Tests:* none dedicated (dev convenience, not a system requirement).
- *Verification:* manual run + visual check of the public menu.
- *Expected result:* Demonstrable local menu content.
- *Rollback notes:* re-running is safe; a `--fresh` migrate/seed cycle in local dev clears it entirely with no production impact, since it's never part of the default chain.

**P3‑T29 — Unit tests**
- *Purpose:* §23.1.
- *Dependencies:* corresponding implementation tasks.
- *Files to create:* files listed in §23.1.
- *Files to modify:* none.
- *Files to keep untouched:* Phase 1/2 unit tests.
- *Database changes:* none.
- *Implementation details:* as specified in §23.1.
- *Authorization:* N/A.
- *Validation:* `./vendor/bin/pest --filter=Domains\\Menu` (unit) green.
- *Tests:* this task is the tests.
- *Verification:* Pest run.
- *Expected result:* Business-logic correctness locked in.
- *Rollback notes:* N/A.

**P3‑T30 — Feature tests**
- *Purpose:* §23.2.
- *Dependencies:* P3‑T29 and all implementation tasks.
- *Files to create:* files listed in §23.2.
- *Files to modify:* none.
- *Files to keep untouched:* Phase 1/2 feature tests.
- *Database changes:* none.
- *Implementation details:* as specified in §23.2, including the explicit N+1 regression assertion.
- *Authorization:* N/A.
- *Validation:* full HTTP-level suite green.
- *Tests:* this task is the tests.
- *Verification:* Pest run.
- *Expected result:* End-to-end confidence, including the branch-override and localization guarantees.
- *Rollback notes:* N/A.

**P3‑T31 — Re-run full Phase 1–3 suite (regression check)**
- *Purpose:* Confirm Phase 3 didn't regress Phase 1/2.
- *Dependencies:* P3‑T30.
- *Files to create/modify:* none.
- *Files to keep untouched:* everything.
- *Database changes:* none.
- *Implementation details:* `./vendor/bin/pest` (whole suite, not just `Domains/Menu`).
- *Authorization:* N/A.
- *Validation:* zero failures anywhere, not just in the new tests.
- *Tests:* the entire existing suite.
- *Verification:* Pest run.
- *Expected result:* Confirmed no cross-phase breakage.
- *Rollback notes:* if a Phase 1/2 test now fails, that's a Phase 3 regression to fix before proceeding — not a pre-existing issue to ignore (T01 already confirmed the baseline suite was green before Phase 3 started).

**P3‑T32 — Quality gates**
- *Purpose:* §26.
- *Dependencies:* P3‑T31.
- *Files to create/modify:* minor style fixes if any.
- *Files to keep untouched:* everything of substance.
- *Database changes:* none.
- *Implementation details:* Pint, PHPStan (if configured), `npm run build`.
- *Authorization:* N/A.
- *Validation:* all green.
- *Tests:* N/A (tooling, not tests).
- *Verification:* command output.
- *Expected result:* Merge-ready.
- *Rollback notes:* N/A.

**P3‑T33 — Final Definition-of-Done verification & documentation**
- *Purpose:* Close the phase.
- *Dependencies:* P3‑T32.
- *Files to create/modify:* `README.md`/architecture notes updated with the new domain, the new config keys (`rms.locales`), and the deferred-concepts list (§11.1).
- *Files to keep untouched:* everything else.
- *Database changes:* none.
- *Implementation details:* walk §29's checklist line by line against the real system.
- *Authorization:* N/A.
- *Validation:* every line checked.
- *Tests:* N/A.
- *Verification:* manual sign-off.
- *Expected result:* Phase 3 formally complete; Phase 4 may begin.
- *Rollback notes:* N/A — this task only verifies and documents.

---

## 28. Verification Commands

| Command | Why / when | Success means | If it fails |
|---|---|---|---|
| `composer validate` | T02 | `composer.json` is well-formed | Fix before touching dependencies |
| `php artisan about` | T02, T33 | Env/DB/cache/queue drivers unchanged since Phase 2 | Investigate before proceeding |
| `php artisan config:clear` | after T07 | Config cache doesn't mask the new `rms.locales` keys | Re-run; check for a syntax error in `config/rms.php` |
| `php artisan migrate:status` | after T08–T10 | All three new Phase 3 migrations show `Ran`, nothing else changed | Roll back per that task's Rollback Notes, fix, retry |
| `php artisan route:list --path=admin/menu` | T21 | Matches §18.1 exactly | Check route file/group middleware |
| `php artisan route:list --path=menu` | T21 | Matches §18.2 exactly | Same as above |
| `./vendor/bin/pest` | T29–T31, T32 | Every test, old and new, green | Fix the specific failure; never skip |
| `./vendor/bin/pint --test` | T32 | No style violations | `./vendor/bin/pint` (no `--test`) to auto-fix, re-verify |
| `./vendor/bin/phpstan analyse` | T32, only if configured from Phase 0 | No new errors | Address findings, or document a false positive |
| `npm install && npm run build` | T32 | Vite build succeeds | Check for accidental non-Bootstrap dependency creep in new views/JS |

Do not blindly run every command without first confirming the relevant tool/dependency actually exists in the project, per the brief's explicit instruction — this list is potential, not mandatory-as-written.

Never run `composer create-project`, `laravel new`, `git reset --hard`, `git clean -fd`, or any destructive command as part of this phase's verification.

---

## 29. Definition of Done

- [ ] Menu domain integrates with the existing architecture (folder structure, Controller-thinness convention, Policy pattern) — no second architecture introduced.
- [ ] `menu_categories`, `menu_items`, `menu_item_branch` exist with exactly the columns/constraints in §7.
- [ ] Categories are manageable: create/edit/(soft-)delete/activate/deactivate/move-up/move-down, all Policy-gated.
- [ ] Items are manageable: create/edit/(soft-)delete/activate/deactivate/toggle-availability/move-up/move-down/image-upload, all Policy-gated.
- [ ] Arabic and English both work; name required in both, description optional per locale, admin fallback vs. public omission behave exactly as §16.4 specifies.
- [ ] Active/inactive works exactly as §12.1/§15 specifies (fully hidden when inactive).
- [ ] Available/unavailable works exactly as §12.1/§15 specifies (shown with an indicator, never hidden, when active-but-unavailable).
- [ ] Ordering (move-up/move-down) works, category-scoped for items, transactionally safe.
- [ ] Branch-specific behavior matches Option C exactly: no override rows needed for the common case; price/availability overrides work independently, per branch, without duplicating the item.
- [ ] Pricing is `DECIMAL(10,2)`, validated to two decimal places, displayed via `restaurants.currency_code`.
- [ ] Images use the existing storage abstraction exclusively; re-encoded on upload; UUID filenames; safe replace/delete sequencing.
- [ ] Authorization is enforced via `view-menu`/`manage-menu` only — **no new permission was added**.
- [ ] Validation is implemented via Form Requests for every mutating endpoint, including the cross-restaurant category-ownership rule.
- [ ] Public menu works: read-only, locale-aware, branch-aware, N+1-safe (asserted by test, not assumed), RTL/LTR correct.
- [ ] Customer ordering is NOT implemented anywhere in the diff.
- [ ] QR sessions are NOT implemented anywhere in the diff.
- [ ] The full Phase 1–3 Pest suite passes, not just Phase 3's own tests (T31).
- [ ] Static analysis passes where configured; formatting passes; frontend builds.
- [ ] Previous phases remain functional — confirmed by re-running their own tests, not assumed.
- [ ] No unnecessary packages were introduced (image library only if genuinely absent from Phase 0; no AWS SDK; no Livewire/Vue/React/Inertia/Tailwind/Alpine.js; Redis not made mandatory).
- [ ] No architectural drift occurred: zero touches to any Phase 1/Phase 2 file (§5), zero new repositories, zero new events beyond the explicit "none" decision in §22.
- [ ] Every deviation found during the audit (§3) is documented (§5's log), and any architectural one was approved before implementation.

---

## 30. Expected Final Project Tree

```
app/
└── Domains/
    ├── Auth/                                        [unchanged]
    ├── Restaurant/                                    [unchanged]
    └── Menu/
        ├── Actions/
        │   ├── CreateMenuCategoryAction.php             [created]
        │   ├── UpdateMenuCategoryAction.php               [created]
        │   ├── DeleteMenuCategoryAction.php                 [created]
        │   ├── MoveMenuCategoryAction.php                     [created]
        │   ├── CreateMenuItemAction.php                         [created]
        │   ├── UpdateMenuItemAction.php                           [created]
        │   ├── DeleteMenuItemAction.php                             [created]
        │   ├── ToggleMenuItemActiveAction.php                         [created]
        │   ├── ToggleMenuItemAvailabilityAction.php                     [created]
        │   └── MoveMenuItemAction.php                                     [created]
        ├── DTOs/
        │   ├── MenuCategoryDTO.php                                          [created]
        │   └── MenuItemDTO.php                                                [created]
        ├── Http/
        │   ├── Controllers/
        │   │   ├── MenuCategoryController.php                                  [created]
        │   │   ├── MenuItemController.php                                        [created]
        │   │   └── PublicMenuController.php                                        [created, public]
        │   └── Requests/
        │       ├── StoreMenuCategoryRequest.php                                     [created]
        │       ├── UpdateMenuCategoryRequest.php                                      [created]
        │       ├── StoreMenuItemRequest.php                                             [created]
        │       └── UpdateMenuItemRequest.php                                              [created]
        ├── Models/
        │   ├── MenuCategory.php                                                            [created]
        │   └── MenuItem.php                                                                  [created]
        ├── Policies/
        │   ├── MenuCategoryPolicy.php                                                          [created]
        │   └── MenuItemPolicy.php                                                                [created]
        ├── Providers/
        │   └── MenuServiceProvider.php                                                             [created]
        └── Services/
            ├── MenuItemImageService.php                                                             [created]
            └── PublicMenuQueryService.php                                                              [created]

config/
└── rms.php                                                                                             [extended — locales.* keys]

database/
├── migrations/
│   ├── xxxx_create_menu_categories_table.php                                                            [created]
│   ├── xxxx_create_menu_items_table.php                                                                   [created]
│   └── xxxx_create_menu_item_branch_table.php                                                              [created]
├── factories/
│   ├── MenuCategoryFactory.php                                                                              [created]
│   └── MenuItemFactory.php                                                                                    [created]
└── seeders/
    └── DemoMenuSeeder.php                                                                                       [created, optional/dev-only]

resources/
├── js/
│   └── menu.js                                                                                                   [created]
├── lang/{en,ar}/                                                                                                   [extended]
└── views/
    ├── layouts/app.blade.php                                                                                       [extended nav, Phase 1 file]
    ├── admin/menu/{categories,items}/*.blade.php                                                                     [created]
    └── menu/public.blade.php                                                                                           [created, public]

routes/
├── web.php                                                                                                            [extended — one require line]
└── domains/
    └── menu.php                                                                                                        [created]

tests/
├── Unit/Domains/Menu/*                                                                                                  [created]
└── Feature/Domains/Menu/*                                                                                                 [created]

Untouched (explicitly out of scope):
Domains/QRSession/, Domains/Orders/, Domains/Kitchen/,
Domains/Payment/, Domains/Reporting/ — all remain empty/absent.
Every Phase 1 (Domains/Auth) and Phase 2 (Domains/Restaurant) file — zero modifications (§5).
```

---

## 31. Risks / Possible Conflicts

| Risk | Impact | Likelihood | Mitigation |
|---|---|---|---|
| Phase 0–2 doesn't actually match this plan's assumptions once really audited | High (blocks Phase 3) | Medium, since no real audit has occurred yet this session | P3‑T01–T05 surface this immediately, before any Phase-3-specific code is written |
| Phase 0's storage abstraction doesn't have the exact method shape assumed (§17) | Medium | Low–Medium | T04/T15 verify its real signatures first rather than trusting this document's method names blindly |
| Image re-encoding library not present and incompatible once actually installed | Low | Low | T06 verifies/installs early, before anything depends on it |
| The Option C branch-override design (§13) is judged more complexity than a single-branch V1 restaurant needs right now | Low (the sparse design means zero cost when unused) | Low | Flagged explicitly in §32 for sign-off; the sparse design specifically minimizes this risk already |
| Deferring add-ons/variants/modifiers (§11.1) is discovered to be needed sooner than Phase 5 | Low (purely additive migration when that time comes) | Low | Documented now so it isn't a surprise later |
| Moving locale configuration to app-level config instead of a `restaurants` column (§16.1) needs revisiting sooner than true multi-tenancy | Low | Low | Config-to-column promotion is a small, well-understood migration when that day comes |
| Reorder-via-swap (§20.1) is judged too limited compared to true drag-and-drop by actual restaurant staff using the UI | Low–Medium (UX preference, not a functional gap) | Low–Medium | Flagged in §32; swapping to a library-based drag-and-drop later doesn't require a data-model change (`sort_order` already supports arbitrary reordering) |
| No caching layer (§24.1) becomes a real problem faster than expected under actual production traffic | Low for V1 scale | Low | `MenuItemAvailabilityChanged` is the named, ready-to-add invalidation hook the moment this is observed, not theorized |

---

## 32. Decisions Requiring Approval

Everything **not** listed here is a standard implementation detail the Developer Agent may proceed with directly.

1. **No add-ons/variants/modifiers/allergens/schedules in Phase 3 (§11.1).** Alternative: build a minimal `ModifierGroup`/`Modifier` structure now anyway, anticipating Phase 5's need, accepting a data model with no current consumer.
2. **Branch-menu architecture: Option C, sparse override pivot (§13).** Alternative: Option B (fully shared, no branch variation at all) if the product owner is confident no branch will ever need different pricing/availability, trading away that capability for a marginally simpler schema.
3. **No `menu_category_branch` pivot — category-level branch variation achieved only indirectly through item-level overrides (§13.3).** Alternative: build the parallel category pivot now for a cleaner, more explicit "hide this whole category at this branch" capability.
4. **Locale configuration as app-level config, not a `restaurants` column (§16.1).** Alternative: add `restaurants.supported_locales`/`default_locale` now, matching the Master Plan's original sketch, even though nothing else in the system currently reads a per-restaurant value for this.
5. **No `toggle-menu-availability` permission for kitchen/waiter roles yet (§9.2).** Alternative: seed it now (following Phase 1's "seed early" precedent), even with no Phase 3-built UI to consume it, so Phase 6/7 inherit a ready-made permission rather than adding their own.
6. **Reordering via up/down buttons, not drag-and-drop (§20.1).** Alternative: implement HTML5 native drag-and-drop despite its touch/accessibility weaknesses, for a more modern-feeling admin UX.
7. **Deletion is soft-delete-only for both categories and items, with a hard block on deleting a category that still has items (§11.3).** Alternative: allow cascade-deleting a category's items along with it, trading safety for a one-step "remove this whole category" convenience.
8. **No caching layer for the public menu (§24.1).** Alternative: add a simple time-based cache now anyway, as a precaution, accepting the added invalidation complexity (`MenuItemAvailabilityChanged` would need to be built after all) before there's evidence it's needed.

---

## 33. Phase Boundary Verification

Confirmed **not** implemented anywhere in this plan or its resulting diff:

```
Customer QR Session       — not built; /menu/{branch} is unauthenticated but is not a session
Order / OrderItem / Cart  — no such table, model, route, or view exists
Kitchen                   — not built
Waiter                    — not built (§9.2's deferred permission is a note, not an implementation)
Cashier                   — not built
Payment Processing        — not built
Payment Gateways          — not built
Reporting                 — not built
Inventory                 — is_available is a manual flag; no stock/quantity concept exists (§12.2)
Loyalty / CRM             — not built
Notifications             — not built
WebSockets / Reverb       — not built; no polling even added yet, since there's nothing time-sensitive to poll
Mobile Apps                — not built
True Multi-Tenancy         — restaurant_id scoping only, no tenant-isolation middleware, no per-restaurant locale config (§16.1 deliberately keeps this at app-config level for exactly this reason)
```

Menu is referenced only as a **future consumer relationship**, never an implementation: Phase 4 will call `PublicMenuQueryService` from within a real QR session; Phase 5 will reference `menu_item_id` from `order_items` (and will need to add the delete-guard `DeleteMenuItemAction` currently lacks, §12.3); Phase 6 may eventually want the deferred `toggle-menu-availability` permission (§9.2); Phase 9 may eventually want a `MenuItemAvailabilityChanged` event once there's a real listener for it (§22). None of these are implemented here — they are the documented seams Phase 3 leaves clean for those phases to attach to.
