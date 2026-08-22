# Phase 1 — Authentication & RBAC
## Implementation Plan — Restaurant Management System (RMS)

**Stack:** Laravel 12, PHP 8.2+, MySQL 8, Blade, Bootstrap 5, Vanilla JS, Pest, Laravel Fortify, spatie/laravel-permission
**Status:** Planning only — no application code included, per instructions.
**Companion document:** This plan is written to be consistent with the previously delivered *RMS Software Implementation Plan* (master architecture document). Where this plan references "the Master Plan," it means that document's §1–§13, particularly its Phase 0 ("Foundations") deliverables.

---

## Preface — Session Constraint & How This Plan Was Produced

No repository was made available to inspect in this session — only the planning brief. This plan is therefore written **against the Phase 0 foundation as defined in the Master Plan** (domain folder scaffolding, `DomainServiceProvider`, Bootstrap 5 via Vite, Pest, localization foundation, `config/rms.php`, code-quality tooling), not against a verified live codebase.

This is a deliberate and safe starting point, **not a substitute for the real audit**. The first implementation task below (P1‑T01) is exactly that audit, executed for real against the actual project before anything else happens. Every subsequent task in this plan is written as a conditional instruction — *"if Phase 0 provided X, reuse it; if not, treat it as a dependency gap and flag it rather than silently building a parallel version."* This satisfies §3/§4/§59 of the brief without pretending to have inspected code that wasn't provided.

---

## 1. Executive Summary

Phase 1 delivers the complete staff identity and authorization foundation for RMS: secure login/logout, admin-provisioned staff accounts (no public registration), password reset, a six-role RBAC model built on `spatie/laravel-permission`, policy-backed server-side authorization, and the minimum staff-management UI needed to operate that RBAC model. It explicitly excludes every operational domain (Restaurant, Menu, QR, Orders, Kitchen, Payment, Reporting) and the full Admin Panel — those are later phases. Phase 1's job is narrow and foundational: **prove that a person is who they say they are, and prove that the system can correctly say yes/no to "can this person do this" for every future domain to build on.**

The plan below is organized so an AI Developer Agent can execute it top-to-bottom (§28, ordered) without making architectural decisions — every non-trivial choice (Fortify feature toggles, password provisioning strategy, role-escalation rules, session-invalidation mechanism, repository/DTO scope) is decided explicitly in the relevant section, with rationale, so the agent implements rather than designs.

---

## 2. Phase Objective

By the end of Phase 1:

- Staff can log in and log out securely; sessions regenerate on login and invalidate on logout.
- Inactive and soft-deleted accounts cannot authenticate, even with correct credentials.
- Password reset works end-to-end without requiring a live external mail provider in local development.
- Administrators provision staff accounts — there is no public registration surface.
- Six roles exist (`super_admin`, `admin`, `manager`, `cashier`, `waiter`, `kitchen_staff`) with a precise, tested permission matrix.
- Role assignment is centralized, transactional, audited at the event level, and structurally incapable of privilege escalation.
- Every authorization decision is enforced server-side (Policy + Spatie permission), never only in Blade.
- `users.restaurant_id` / `users.branch_id` exist and are usable for scoping decisions today, without any Restaurant/Branch table existing yet.
- The RBAC/auth surface is covered by unit and feature tests, including a dataset-driven role × permission matrix.
- Phase 2 (Restaurant/Branch/Table) can begin immediately, with a stable `User` model and a stable permission-naming convention to build on.

---

## 3. Current Project Audit

### 3.1 What this plan assumes (see Preface)

No live codebase was available this session. Sections 6–27 of this plan are written against the Master Plan's Phase 0 deliverables as the assumed baseline.

### 3.2 Mandatory audit procedure (first real action, before any change)

The Developer Agent must run this audit against the *actual* project before starting P1‑T02 onward, and reconcile any divergence from the assumptions in §4 using the process in §59 of the original brief (identify → assess compatibility → preserve valid work → propose change → avoid silent redesign).

| Check | Command / inspection |
|---|---|
| Git state | `git status`, `git branch`, `git log -n 5` |
| Dependencies | inspect `composer.json`, `composer.lock`, `package.json`, `package-lock.json` |
| Frontend build | inspect `vite.config.js`/`.ts`, confirm Bootstrap 5 present, confirm no Tailwind/Livewire/Vue/React/Inertia |
| Middleware bootstrap | inspect `bootstrap/app.php`, `bootstrap/providers.php` (Laravel 12 no longer uses `app/Http/Kernel.php`) |
| Auth config | inspect `config/auth.php` — confirm `providers.users.model`, confirm `guards.web` |
| Fortify | check whether `laravel/fortify` is installed; check for `config/fortify.php` and any existing `FortifyServiceProvider` |
| Spatie permission | check whether `spatie/laravel-permission` is installed; check for `config/permission.php` |
| Spatie translatable | check whether `spatie/laravel-translatable` is installed (Phase 0 dependency, not used by Phase 1 directly) |
| Domain scaffolding | inspect `app/Domains`, `app/Shared`, `app/Providers/DomainServiceProvider.php` |
| RMS config | inspect `config/rms.php` |
| Routes | inspect `routes/web.php`, `routes/domains/*.php` |
| Database | `php artisan migrate:status` |
| Tests | inspect `tests/`, confirm Pest is configured (`tests/Pest.php`) |
| Env | inspect `.env.example` for `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE`, `MAIL_MAILER` |

**Rule:** if anything above is missing that Phase 1 needs, it is a **Phase 0 dependency gap**, logged and flagged (§33), not silently rebuilt as part of Phase 1's own scope creep.

---

## 4. Phase 0 Dependency Verification

| Dependency | Expected state (per Master Plan Phase 0) | Required for | If missing |
|---|---|---|---|
| `app/Domains/*`, `app/Shared/*` folders | Present, empty or minimally scaffolded | Placing all Phase 1 code correctly | Create only the subfolders Phase 1 needs (`Domains/Auth/*`, `Shared/Models`) — do not build out unrelated domains |
| `Shared/Contracts/RepositoryInterface` | A thin marker/base contract, not a fat generic CRUD class | `UserRepositoryInterface extends RepositoryInterface` | If absent, `UserRepositoryInterface` stands alone; do not invent a generic base class just to satisfy this line item |
| `app/Providers/DomainServiceProvider.php` | Aggregates each domain's own service provider | Registering `Domains/Auth/Providers/*` | If absent, create it now — it is a Phase-0-level concern but trivial and blocking, so Phase 1 may create the aggregator itself while still registering only its own Auth providers into it |
| Bootstrap 5 via Vite | Installed, building | All Phase 1 Blade views | If absent, this is a genuine Phase 0 gap — flag, do not silently install a different CSS framework |
| Pest | Installed and configured | All Phase 1 tests | Flag as a Phase 0 gap if missing; Phase 1 cannot proceed without a working test runner |
| Localization foundation | `lang/en`, `lang/ar`, locale-resolution middleware | Auth/staff UI translations | If a locale-switch mechanism exists, extend it minimally for authenticated users (see §22); if it doesn't exist at all, that is a Phase 0 gap |
| `config/rms.php` | Present, holding cross-cutting config | Housing Phase 1 config keys (e.g. `qr_session_ttl_minutes` is irrelevant here, but the file itself is the right home for any new Auth-related config) | Create the file with just the keys Phase 1 needs if wholly absent |
| Code quality tooling | Pint config, optionally Larastan | §27 | If absent, run Pint with Laravel's default preset for the Phase 1 diff only; do not establish org-wide tooling as a side effect of an Auth phase |

---

## 5. Assumptions

These carry forward, and add to, the Master Plan's §1.2 assumptions:

| # | Topic | Decision | Rationale |
|---|---|---|---|
| B1 | Auth backend | Laravel Fortify, headless, fully custom Bootstrap 5 views | Matches brief; Breeze not used |
| B2 | Public registration | Disabled. Staff are admin-provisioned only | Explicit requirement (§8 of brief) |
| B3 | Email verification | **Disabled in V1.** Admin already vouches for the email at provisioning time; enabling verification adds friction with no real security gain for this flow | Documented decision, see §7 |
| B4 | Two-factor authentication | **Deferred**, not built in Phase 1 | Operational simplicity for V1 restaurant staff; architecture doesn't block enabling it later, see §7 |
| B5 | Initial staff password | Admin sets a temporary password at creation; system **forces a password change on first login** via `password_changed_at` | Avoids a hard dependency on invitation-email deliverability while still being secure; see §17/§35 discussion below |
| B6 | `restaurant_id`/`branch_id` FKs | Added now as **nullable, unconstrained** columns (no FK constraint yet); real FK constraint added in a Phase 2 migration once `restaurants`/`branches` exist | Only technically sound option — see §8 |
| B7 | `super_admin` authorization | Implemented via a `Gate::before` bypass, **not** by assigning every individual permission to the role | Standard Spatie best practice; avoids needing to touch the seeder every time a new permission is added in a later phase |
| B8 | Permission catalog scope | The **full, stable** permission-naming catalog (including permissions for domains not yet built) is seeded now; **enforcement** (Policies/Gates checking those permissions) is added domain-by-domain as each phase is built | Satisfies the brief's explicit requirement that the naming convention "must remain stable across future phases," at effectively zero cost since an unseeded-but-unenforced permission string has no attack surface |
| B9 | Deactivation session invalidation | Implemented **both** proactively (delete the user's `sessions` table rows at deactivation time) **and** defensively (middleware re-checks `is_active` on every authenticated request) | Immediate effect + defense in depth, see §15 |
| B10 | Password self-service | Reuses Fortify's native `updatePasswords` feature/route (`PUT /user/password`) with a custom action bound via `Fortify::updatePasswordsUsing()`, rather than a bespoke change-password controller | Idiomatic Fortify extension point; less code, fewer routes to secure independently |

---

## 6. Authentication Architecture

```
Login Page (Bootstrap 5 Blade)
        │
        ▼
Fortify's internal login pipeline
 (rate limiter → credential validation via
  Fortify::authenticateUsing() closure → 2FA step [skipped, deferred] →
  login → session regeneration)
        │
        ▼
Illuminate\Auth\Events\Login fired (native Laravel event)
        │
        ▼
Domains/Auth listener: update last_login_at
        │
        ▼
Redirect to authenticated landing route
```

Fortify owns the request/response cycle for login, logout, password reset, and password confirmation. RMS-specific code plugs into Fortify's documented extension points rather than re-implementing what Fortify already does correctly:

- **Custom credential resolution:** `Fortify::authenticateUsing(Closure $callback)` — resolves the user by email (soft-deleted users are automatically excluded by Eloquent's default global scope, no extra code needed), verifies the password with `Hash::check`, and additionally rejects if `is_active === false`, returning `null` (which Fortify surfaces as a generic "these credentials do not match our records" failure — **not** a distinct "your account is inactive" message; see §23 for why this is intentional).
- **Custom views:** `Fortify::loginView()`, `Fortify::requestPasswordResetLinkView()`, `Fortify::resetPasswordView()`, `Fortify::confirmPasswordView()` each bound to our Bootstrap 5 Blade paths.
- **Custom password-update action:** `Fortify::updatePasswordsUsing(UpdateUserPasswordAction::class)` — see §14.

Session regeneration on login and invalidation on logout are Fortify/Laravel's native behavior and require no custom code — only verification during the audit (§3) that the pipeline hasn't been altered.

---

## 7. Fortify Configuration

| Fortify feature | Decision | Rationale |
|---|---|---|
| `Features::registration()` | **Disabled** | No public registration; staff are provisioned via `RegisterStaffAction` |
| `Features::resetPasswords()` | **Enabled** | Required baseline functionality |
| `Features::emailVerification()` | **Disabled** | See B3 — admin already vouches for the email; `email_verified_at` column is kept (harmless, standard) but left `null` and unused in V1, so the feature can be switched on later without a further migration |
| `Features::updateProfileInformation()` | **Disabled in Phase 1** | Profile self-editing (name/email change) is a small, legitimate future addition but isn't part of the "authentication foundation" scope; defer to when staff-facing account settings screens are actually built |
| `Features::updatePasswords()` | **Enabled** | Reused both for voluntary password changes and for the forced first-login change (see §17) |
| `Features::twoFactorAuthentication()` | **Disabled / deferred** | See §29 discussion below and B4 |

Password confirmation (`password.confirm` middleware) is provided unconditionally by Fortify's base routing regardless of the feature toggles above, and is applied to the two most sensitive Phase 1 actions: role assignment and staff deactivation (§20).

**Provider placement:** Fortify's bootstrapping (route/view/action bindings, rate limiter definition) lives in `Domains/Auth/Providers/FortifyServiceProvider.php` — kept separate from `Domains/Auth/Providers/AuthServiceProvider.php`, which owns Policy registration, repository bindings, and the `Gate::before` super-admin bypass. This keeps "how Fortify is wired" and "how RMS authorization works" as two distinct, small, readable classes rather than one growing file. Both are registered through the existing `DomainServiceProvider` aggregator from Phase 0.

---

## 8. User Database Design

The base Laravel 12 `users` migration already provides `id`, `name`, `email` (unique), `email_verified_at`, `password`, `remember_token`, `timestamps`. Phase 1 adds an **extension migration** rather than recreating the table:

| New column | Type | Constraints | Purpose |
|---|---|---|---|
| `restaurant_id` | UNSIGNED BIGINT | nullable, **no FK constraint yet**, indexed | Future restaurant scoping (see below) |
| `branch_id` | UNSIGNED BIGINT | nullable, **no FK constraint yet**, indexed | Future branch scoping |
| `phone` | VARCHAR(30) | nullable | Contact info |
| `locale` | VARCHAR(5) | not null, default `en` | Staff UI language preference |
| `is_active` | BOOLEAN | not null, default `true`, indexed | Operational account status — distinct from soft-deletion (see below) |
| `last_login_at` | TIMESTAMP | nullable | Populated by the `Login` event listener |
| `password_changed_at` | TIMESTAMP | nullable | `null` = must change password before proceeding (see §17); set on every successful password update thereafter |
| `deleted_at` | TIMESTAMP | nullable (SoftDeletes) | Record lifecycle — see below |

**`is_active` vs `deleted_at` — explicit semantics:**
- `is_active = false`: the account still exists and represents a real staff member, but is temporarily barred from logging in (e.g., on leave, suspended). Reversible via `DeactivateUserAction`/`ActivateUserAction`.
- `deleted_at` set (soft delete): the account is considered removed from the system (e.g., staff member left permanently). Excluded from default queries entirely, including authentication (Eloquent's default global scope already handles this — no extra logic needed). Reversible only via an explicit `restore()`, which is **not** exposed in Phase 1's UI (no restore use case defined yet — if needed later, it belongs to the Admin Panel phase).

**FK strategy for `restaurant_id`/`branch_id` (per brief §10's explicit requirement to document this):** Since `restaurants`/`branches` don't exist yet, these columns are added now as plain nullable `UNSIGNED BIGINT` columns with **no foreign key constraint**. A **Phase 2** migration will run `Schema::table('users', fn (Blueprint $table) => $table->foreign('restaurant_id')->references('id')->on('restaurants')...)` once the target tables exist. This is safe: the columns are usable for raw-integer scoping comparisons in Policies today (§13), and adding a constraint later on an already-populated nullable column is a standard, low-risk additive migration.

**2FA columns:** not added in Phase 1 (see §29). Adding them later is a small additive migration (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`), so deferring costs nothing structurally.

---

## 9. Spatie Permission Architecture

- Package: `spatie/laravel-permission`, guard: **`web`** only. No additional guards are introduced — there is a single authenticated actor type (staff) in Phase 1; customers never authenticate via Laravel's guard system (they use QR sessions, a wholly separate mechanism built in Phase 4).
- `User` model gets the `Spatie\Permission\Traits\HasRoles` trait (which also provides direct-permission methods, though Phase 1 uses **role-based** permissions exclusively — see below).
- Spatie's five tables (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`) are created via Spatie's own publishable migration, unmodified.
- **Direct user permissions:** not used in Phase 1. All permission grants flow through roles. This is a deliberate simplicity decision — direct per-user permission overrides are a real Spatie capability but add a second axis of "why can this user do that" that isn't justified by any Phase 1 requirement. If a future phase needs it (e.g., "this one waiter can also record payments"), it can be introduced then without any schema change.
- **Cache:** Spatie caches permissions in the default cache store. `RolePermissionSeeder` explicitly forgets the cache at the start of its run (`app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions()`), and role/permission changes made through `AssignRoleAction` rely on Spatie's own automatic cache invalidation on write.
- **Middleware aliases** (`role`, `permission`, `role_or_permission`) are registered in `bootstrap/app.php`'s `->withMiddleware()` closure — Laravel 12 no longer uses `app/Http/Kernel.php`, so this is a Laravel-12-specific wiring step the audit (§3) must confirm hasn't already been partially done incorrectly.

---

## 10. Roles

| Role | Level | Scope |
|---|---|---|
| `super_admin` | System | Bypasses all permission checks (`Gate::before`). Intended for future multi-restaurant platform operators. Not restaurant-scoped. |
| `admin` | Restaurant | Full operational authority within their own `restaurant_id`. Manages staff, roles (excluding admin/super_admin), restaurant settings, branches, tables, menu, reports. |
| `manager` | Restaurant/Branch | Operational management: menu, tables, orders, reports. No staff/role/system administration. |
| `cashier` | Branch | Views relevant orders, records payments, views invoices. |
| `waiter` | Branch | Views tables, creates/manages waiter-placed orders, progresses waiter-legal order states. |
| `kitchen_staff` | Branch | Views kitchen-relevant orders, progresses kitchen-legal order/item states. |

No user-facing "customer" role exists — customers are never `users` rows (Master Plan §5.1/§4.3).

---

## 11. Permission Matrix

**Naming convention** (stable across all future phases, per the brief's requirement): `{verb}-{resource}`, coarse-grained at the business-capability level (e.g. one `manage-menu`, not five split CRUD permissions for menu — reserved granularity, like Orders below, is only used where different roles genuinely need different *slices* of the same resource).

The catalog below is seeded in full now (B8). Columns marked "—" have no grant. `view-orders`/`update-orders` etc. represent *coarse capability gates*; the *specific* transitions a role may perform within that capability (e.g., which order-status transitions a waiter vs. kitchen role may make) are enforced later, by the Order State Machine + `OrderPolicy` in Phase 5/6 — Spatie answers "can this role touch orders at all," not "which exact transition."

| Permission | super_admin | admin | manager | cashier | waiter | kitchen_staff | Enforced in Phase 1? |
|---|:---:|:---:|:---:|:---:|:---:|:---:|---|
| `view-users` | bypass | ✓ | — | — | — | — | **Yes** |
| `manage-users` | bypass | ✓ | — | — | — | — | **Yes** |
| `assign-roles` | bypass | ✓* | — | — | — | — | **Yes** (*see §16 escalation limits) |
| `view-restaurant` | bypass | ✓ | — | — | — | — | No (Phase 2) |
| `manage-restaurant` | bypass | ✓ | — | — | — | — | No (Phase 2) |
| `manage-branches` | bypass | ✓ | — | — | — | — | No (Phase 2) |
| `view-tables` | bypass | ✓ | ✓ | — | ✓ | — | No (Phase 2) |
| `manage-tables` | bypass | ✓ | ✓ | — | — | — | No (Phase 2) |
| `view-menu` | bypass | ✓ | ✓ | — | ✓ | ✓ | No (Phase 3) |
| `manage-menu` | bypass | ✓ | ✓ | — | — | — | No (Phase 3) |
| `view-orders` | bypass | — | ✓ | ✓ | ✓ | ✓ | No (Phase 5/6) |
| `create-orders` | bypass | — | — | — | ✓ | — | No (Phase 5/7) |
| `update-orders` | bypass | — | ✓ | — | ✓ | ✓ | No (Phase 5–7) |
| `cancel-orders` | bypass | — | ✓ | — | — | — | No (Phase 5) |
| `record-payment` | bypass | — | — | ✓ | — | — | No (Phase 8) |
| `view-reports` | bypass | ✓ | ✓ | — | — | — | No (Phase 9) |
| `manage-settings` | bypass | ✓ | — | — | — | — | No (Phase 10) |

**Why `admin` has no `view-orders`/`record-payment`:** per the brief's §13 description, admin's remit is staff/roles/restaurant configuration/menu/branches/tables/reports — operational order handling belongs to manager/cashier/waiter/kitchen. This is a deliberate precision choice, not an oversight: granting admin blanket operational permissions "because they're an admin" is exactly the imprecision the brief warns against (§13: "must NOT blindly grant permissions based only on these descriptions"). If the product owner wants admin to also see live orders, that's a one-line seeder change once Orders exists — flagged in §34.

---

## 12. Authorization Architecture

Three-layer model, each with a distinct responsibility, avoiding triplicated logic:

```
Spatie (role → permission)   → "Does this role even have this capability, in principle?"
Policy (entity-specific)     → "Given this specific user and this specific target, is this
                                 particular action allowed?" (includes restaurant/branch scope,
                                 self-management rules, privilege-escalation rules)
Action (business invariant)  → Final, defense-in-depth safety check — re-verified because
                                 Actions may be invoked outside the HTTP layer (console
                                 commands, future queued jobs) where Policy/Form-Request
                                 authorization was never in the call path to begin with.
```

Flow for a mutating request:

```
HTTP Request → Form Request (authorize() delegates to Policy) → Action
                                                                    │
                                                        (re-checks the same
                                                         invariant defensively)
```

`@can`/`@cannot` in Blade is UI convenience only (hiding buttons a user couldn't use anyway) — every one of those checks has a server-side Policy/Action counterpart that is the actual source of truth.

---

## 13. Policies

### `UserPolicy`

| Method | Rule |
|---|---|
| `viewAny(User $actor)` | `$actor->can('view-users')` |
| `view(User $actor, User $target)` | `$actor->can('view-users')` **and** same-restaurant scope (see below) |
| `create(User $actor)` | `$actor->can('manage-users')` |
| `update(User $actor, User $target)` | `$actor->can('manage-users')` **and** same-restaurant scope **and** `$actor` may not edit a `$target` whose role outranks their own (e.g. admin editing a super_admin) |
| `updateStatus(User $actor, User $target)` (activate/deactivate) | as `update`, plus: `$actor->id !== $target->id` (no self-deactivation), and only `super_admin` may change a `super_admin`'s status |
| `assignRole(User $actor, User $target, string $role)` | `$actor->can('assign-roles')`, same-restaurant scope, `$actor->id !== $target->id`, and `$role` must be in `$actor`'s **assignable-roles set** (§16) |

**Restaurant scope, without a Restaurant model:** because `users.restaurant_id` already exists as a plain integer column (§8), the scope check is a pure value comparison — `$actor->restaurant_id === $target->restaurant_id` (with `super_admin` exempt, since it's `null`-scoped/global). This fully satisfies the brief's cross-restaurant authorization requirement (§45) **without** needing the `restaurants` table to exist, because the policy never queries a `Restaurant` model — it only compares two integers already present on the `users` row.

No other policies are created in Phase 1 (no `RestaurantPolicy`, `OrderPolicy`, etc. — those belong to their own phases).

---

## 14. Staff Account Provisioning

`RegisterStaffAction` (namespace `Domains/Auth/Actions`), invoked only from `StaffController@store` after `StoreStaffRequest` validation + `UserPolicy::create` authorization:

1. Accepts a `RegisterStaffDTO` (see §17).
2. Wraps the following in a DB transaction:
   - Create the `User` row (`password` hashed via `Hash::make`; `password_changed_at` left `null` so the forced-change flow triggers; `restaurant_id`/`branch_id` copied from the DTO, defaulting to the acting admin's own `restaurant_id` unless the actor is `super_admin` and explicitly specifies one).
   - Assign exactly one role via Spatie's `assignRole()`, using the same assignable-roles guard as `AssignRoleAction` (§16) — provisioning and later role changes share one source of truth for "who can grant what."
3. Dispatches `StaffAccountCreated`.
4. Returns the created `User`.

`UpdateUserPasswordAction` (namespace `Domains/Auth/Actions`), implementing Fortify's `UpdatesUserPasswords` contract, bound via `Fortify::updatePasswordsUsing()`:

1. Delegates to Fortify's own validation rules (current-password check when self-service, `Password::defaults()` for the new password).
2. On success, additionally sets `password_changed_at = now()`.

This single action serves both the voluntary "change my password" flow and the forced first-login flow (§17) — no separate controller/route is built for the latter.

---

## 15. User Activation / Deactivation

Single action, two intents, one guarded entry point: `UpdateUserStatusAction(User $target, bool $active, User $actor)`.

- Authorization: `UserPolicy::updateStatus` (§13).
- On deactivation (`$active = false`):
  1. Set `is_active = false`.
  2. **Proactively delete the target's session rows** from the `sessions` table (`SESSION_DRIVER=database`, a Phase 0 assumption already in place) — this kills any currently-active session immediately, rather than waiting for their next request.
  3. Dispatch `UserStatusChanged`.
- On activation (`$active = true`): set `is_active = true`, dispatch `UserStatusChanged`. No session action needed (there's nothing to invalidate).

**Defense-in-depth backstop:** an `EnsureUserIsActive` middleware, applied to the authenticated route group, re-checks `auth()->user()->is_active` on every request and force-logs-out + redirects with a message if false. This covers edge cases the proactive session deletion might miss (e.g., a session driver change in some future environment, or a race between the deactivation write and an in-flight request) — belt and suspenders, per the brief's explicit requirement to define *both* how invalidation happens and why it's safe.

`is_active`/`deleted_at` semantics are as defined in §8 and are not conflated anywhere in this design.

---

## 16. Role Assignment

`AssignRoleAction(User $target, string $role, User $actor)`:

**Assignable-roles matrix** (the actual escalation guard, enforced in code — not just documented):

| Actor's role | May assign |
|---|---|
| `super_admin` | any role, including `admin` and `super_admin` |
| `admin` | `manager`, `cashier`, `waiter`, `kitchen_staff` — **never** `admin` or `super_admin` |
| anyone else | nothing (no `assign-roles` permission) |

This means an `admin` has **no code path** that grants `admin` or `super_admin` to anyone, including themselves — the escalation prevention isn't a runtime "check if it's the same or higher role," it's a hard-coded allow-list per actor role, which is simpler to reason about and simpler to test exhaustively (§30).

Additional rules, all enforced in the Action (not just the Policy, per the defense-in-depth model in §12):
- `$actor->id !== $target->id` — nobody assigns their own role, including `super_admin` (prevents any accidental self-lockout/self-escalation path entirely).
- Role assignment is transactional (Spatie's `syncRoles()`/`assignRole()` call wrapped alongside the dispatch of `UserRoleChanged`, so the event always reflects a committed change).
- Same-restaurant scope applies exactly as in `UserPolicy` (§13).

No raw `$user->assignRole(...)` calls exist anywhere outside this Action.

---

## 17. DTO / Repository Decisions

### DTOs

| Candidate | Decision | Rationale |
|---|---|---|
| `LoginDTO` | **Not created** | Fortify owns the entire login request/response lifecycle through its own internal contract; wrapping it in a parallel DTO adds a layer that duplicates Fortify's validation without creating a real boundary anywhere Phase 1 code actually sits |
| `RegisterStaffDTO` | **Created** | `RegisterStaffAction` is genuinely our own use case with a non-trivial shape (name, email, phone?, password, locale, restaurantId?, branchId?, role) — a typed, immutable carrier is real value here, not decoration |
| `AssignRoleDTO` | **Not created** | Inputs are two primitives (target user, role string) — passing them as typed Action parameters is simpler and equally safe; a DTO here would be ceremony |
| `UserStatusDTO` | **Not created** | Same reasoning as above (target user + boolean) |

`RegisterStaffDTO` properties: `name: string`, `email: string`, `phone: ?string`, `password: string` (plain-text at this boundary only, hashed inside the Action, never logged), `locale: string`, `restaurantId: ?int`, `branchId: ?int`, `role: string`. Immutable (readonly properties), with `fromArray()`/`toArray()` per the `Shared/DTOs/BaseDTO` convention if Phase 0 established one (§4).

### Repository

`UserRepositoryInterface` / `EloquentUserRepository` — **created**, but deliberately narrow. Fortify performs its own credential lookup directly through the auth guard/model and does **not** go through this repository (there's no clean extension point to insert one into Fortify's pipeline, and doing so would fight the framework for no benefit). The repository exists for the queries **RMS's own code** needs:

- `findByEmail(string $email): ?User`
- `paginateForRestaurant(?int $restaurantId, array $filters = []): LengthAwarePaginator`
- `activeStaff(?int $restaurantId = null): Collection`

No `BaseUserRepository`/generic CRUD wrapper is created — every method above represents a real, named query responsibility used by the staff-management UI, not boilerplate scaffolding.

---

## 18. Events / Audit Integration Boundary

| Event | Fired by | Payload | Listener (Phase 1) |
|---|---|---|---|
| `StaffAccountCreated` | `RegisterStaffAction` | created `User`, acting `User` | `LogAuthActivity` — writes a structured line to the standard Laravel log channel |
| `UserRoleChanged` | `AssignRoleAction` | `User $target`, `string $oldRole`, `string $newRole`, `User $actor` | `LogAuthActivity` |
| `UserStatusChanged` | `UpdateUserStatusAction` | `User $target`, `bool $isActive`, `User $actor` | `LogAuthActivity` |

`UserActivated`/`UserDeactivated` from the brief's candidate list are **deliberately consolidated into one `UserStatusChanged` event** carrying a boolean — two events for one conceptual side effect (a status flip) would be pattern-usage without added clarity; a single event with a discriminating field is simpler to listen to and simpler to extend.

**Explicit boundary (per the brief's §47/§25 requirement):** these listeners write to Laravel's normal log channel **only** in Phase 1. They do **not** write to an `audit_logs` table — that table, and the `AuditLogService` that owns it, is Phase 11 (Security Hardening) scope per the Master Plan. When Phase 11 arrives, its job is to swap/extend these same listeners to also persist to `audit_logs`; the events themselves don't change. This is the integration point Phase 11 needs, established now without building the subsystem prematurely.

---

## 19. Authentication Routes

Fortify registers its own routes (`login`, `logout`, `password.request`, `password.email`, `password.reset`, `password.store`/`update`, `password.confirm`, `password.confirm.store`, `user-password.update`) automatically once its features are configured (§7) — **Phase 1 does not redefine these**. The audit step (§3) must confirm via `php artisan route:list --name=password` (and equivalents) that they're actually registered as expected before building anything on top of them.

`routes/domains/auth.php` (per the Master Plan's routing structure) adds only what's genuinely custom:

| Route | Method | Middleware | Purpose |
|---|---|---|---|
| *(none — password change reuses Fortify's `user-password.update`)* | | | See §7/§14 |

That's it for pure authentication — everything else Phase 1 needs is Fortify's own routing, verified not reinvented.

---

## 20. Staff Routes

Also in `routes/domains/auth.php`, grouped under `auth`, `verified`-equivalent (N/A, verification disabled), and `EnsureUserIsActive` middleware:

| Route | Method | Middleware (in addition to base group) | Name |
|---|---|---|---|
| `/staff` | GET | `permission:view-users` | `staff.index` |
| `/staff/create` | GET | `permission:manage-users` | `staff.create` |
| `/staff` | POST | `permission:manage-users` | `staff.store` |
| `/staff/{user}/edit` | GET | `permission:manage-users` | `staff.edit` |
| `/staff/{user}` | PATCH | `permission:manage-users` | `staff.update` |
| `/staff/{user}/activate` | POST | `permission:manage-users`, `password.confirm` | `staff.activate` |
| `/staff/{user}/deactivate` | POST | `permission:manage-users`, `password.confirm` | `staff.deactivate` |
| `/staff/{user}/role` | POST | `permission:assign-roles`, `password.confirm` | `staff.assign-role` |

The `permission:` middleware is Spatie's coarse capability gate (§12); the fine-grained scope/escalation rules live in the Policy and Action, invoked from within each controller method, per §12's layered model. `password.confirm` is required on the three most sensitive mutations (activate/deactivate/assign-role) as extra protection even for an already-authorized, already-permitted admin.

This is the **entire** Phase 1 staff surface — no bulk actions, no CSV export, no advanced filtering UI. The complete Admin Panel remains Phase 10 scope.

---

## 21. Blade / Bootstrap Views

```
resources/views/
├── layouts/
│   └── app.blade.php          (minimal authenticated shell: navbar with user name,
│                                logout button, locale switcher if Phase 0 provided one;
│                                NOT the full dashboard chrome — that's later phases' job
│                                to extend, not Phase 1's job to pre-build)
├── auth/
│   ├── login.blade.php
│   ├── forgot-password.blade.php
│   ├── reset-password.blade.php
│   └── confirm-password.blade.php
└── staff/
    ├── index.blade.php         (list + activate/deactivate/assign-role controls)
    ├── create.blade.php
    └── edit.blade.php          (includes the role-assignment control, scoped to the
                                  acting user's assignable-roles set from §16 — the UI
                                  should not even render options it knows the server
                                  will reject)
```

`guest.blade.php` (unauthenticated shell for the login/reset pages) is assumed to already exist from Phase 0's Bootstrap 5 setup; if not found during the audit, Phase 1 creates a minimal one as a blocking prerequisite, not as scope creep.

No forced-password-change view is built separately — it reuses Fortify's `user-password.update` view slot (§7/§14), with a small conditional banner ("You must set a new password before continuing") rendered when `password_changed_at` is `null`.

All forms: `@csrf`, server-side validation error display (`@error`), Bootstrap 5 form classes, no inline `onclick="..."` business logic.

---

## 22. Localization

Phase 1 extends, and does not replace, whatever Phase 0 established. Two concrete additions:

1. **Translation strings** for: login, logout, email, password, remember me, forgot/reset password, "these credentials do not match our records" (Laravel's default, verify it's already translated by Phase 0's `lang/en`/`lang/ar`), "your account has been deactivated — contact your administrator" (**only used for the deactivation-mid-session redirect message from `EnsureUserIsActive`, never as a login-failure message — see §23 for why**), staff-management labels (name/email/phone/role/status).
2. **Authenticated-user locale preference:** if Phase 0's locale-resolution middleware only handles guest/session-based locale, Phase 1 extends it to prefer `auth()->user()->locale` when authenticated, and the locale switcher (if one exists from Phase 0) persists the choice back to `users.locale` for logged-in staff. This is a small addition to existing middleware, not a new localization system.

RTL/LTR behavior for Arabic is inherited from Phase 0's foundation and simply verified against the new auth/staff views, not re-implemented.

---

## 23. Security

| Concern | Implementation |
|---|---|
| Password hashing | Laravel's default (`bcrypt`, via `Hash::make`) — no custom hashing |
| Password policy | `Password::defaults()` set to minimum length 10, mixed case, numbers, `uncompromised()` (HaveIBeenPwned check) |
| Login throttling | Fortify's built-in `login` rate limiter (default: 5 attempts/minute, keyed by lowercased email + IP) — verified present during audit, not rebuilt |
| Session security | `SESSION_SECURE_COOKIE=true` in production env, `http_only` true (Laravel default), `same_site=lax` (Laravel default, sufficient — no cross-site embedding requirement exists) |
| Session regeneration | Native Fortify behavior on login; verified, not reimplemented |
| Session invalidation | Native on logout; additionally proactive on deactivation (§15) |
| CSRF | Laravel's default `VerifyCsrfToken` stays enabled globally; all forms use `@csrf` |
| Inactive account handling | Rejected in `Fortify::authenticateUsing()` (§6) with the **same generic failure message** as a wrong password — deliberately not a distinct "account inactive" message *at login time*, to avoid confirming to an unauthenticated attacker that a given email belongs to a real (if inactive) account. The distinct, informative "your account has been deactivated" message is reserved for the *mid-session* redirect (§15/§22), where the person is already a previously-authenticated, known party. |
| Deleted account handling | Excluded automatically by Eloquent's default `SoftDeletes` global scope — no extra code |
| Privilege escalation | Hard-coded assignable-roles matrix (§16), no self-role-modification, no self-deactivation |
| Mass assignment | Explicit `$fillable` allow-list on `User` (`name`, `email`, `phone`, `locale`, `restaurant_id`, `branch_id`) — **`password`, `is_active`, `password_changed_at` are deliberately excluded from `$fillable`** and set only via dedicated Action code paths, never via a generic `User::create($request->all())`-style call |
| Sensitive info leakage | No password/reset-token ever logged (§18's `LogAuthActivity` listener payloads are audited to confirm this); production `APP_DEBUG=false` assumed from deployment plan |
| Error messages | Laravel/Fortify's default validation-exception JSON/redirect behavior; no custom stack-trace exposure |
| Cookie security | As above; no additional cookies introduced by Phase 1 beyond Laravel's session cookie |

---

## 24. Database Migrations

Exactly three migrations, in this order:

1. **`xxxx_xx_xx_add_rms_fields_to_users_table.php`** — additive `Schema::table('users', ...)` per §8's column list. No FK constraints on `restaurant_id`/`branch_id` (added in Phase 2).
2. **Spatie's published migration** (`vendor:publish --tag=permission-migrations`) — `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, unmodified.
3. *(No third migration is needed for Fortify — it doesn't require its own tables for the feature set enabled in §7; 2FA columns are explicitly deferred.)*

**Order justification:** migration 1 only needs the base `users` table (already present from Laravel's own skeleton migration, which necessarily predates it), and migration 2 only needs `users` to exist for its morph-map foreign keys — both are satisfiable regardless of which of the two runs first, but they're listed in this order because RMS-specific schema should be reviewed before pulling in a third-party package's schema.

**Indexes:** `users.email` (already unique, from Laravel's base migration), `users.restaurant_id` (single-column index), `users.branch_id` (single-column index), `users.is_active` (single-column index — used on every login attempt and every staff-listing query), composite `(restaurant_id, branch_id)` (supports the staff-listing repository's common filter combination).

No speculative indexes beyond these are added.

---

## 25. Seeders

### `RolePermissionSeeder`

1. Forgets Spatie's permission cache at the start of the run.
2. Creates (via `findOrCreate`, idempotent, no truncation) every permission in the §11 catalog, guard `web`.
3. Creates the six roles (`findOrCreate`, guard `web`).
4. For each role except `super_admin`, calls `syncPermissions()` with exactly the ✓-marked permissions from §11's matrix (declarative — re-running the seeder always converges the role's permission set to match the matrix, rather than only ever adding).
5. Does **not** assign individual permissions to `super_admin` — its authority comes from the `Gate::before` bypass (B7), registered in `Domains/Auth/Providers/AuthServiceProvider::boot()`.

Safe to run repeatedly (`php artisan db:seed --class=RolePermissionSeeder`), including in production as part of every deploy, since it never deletes existing roles/permissions/assignments outside of the declarative `syncPermissions()` re-convergence for the six known roles.

### Super-admin provisioning — **not** a blind seeder

Rather than a `SuperAdminSeeder` with a hardcoded or `.env`-sourced password (rejected — too easy to leave a predictable account in production), Phase 1 builds a dedicated Artisan command:

```
php artisan rms:create-super-admin
```

- Interactively prompts for name, email, and password (hidden input, `Password::defaults()`-validated).
- Refuses to run if a `super_admin` already exists (idempotency/safety — prevents accidental duplicate root accounts).
- Creates the user and assigns the role directly (bypassing `RegisterStaffAction`'s "who may assign this role" guard, since by definition no actor exists yet to perform that assignment — this is the one legitimate, documented exception to "no raw `assignRole()` calls," and it's isolated to this single command).
- Safe to run in any environment, including production, precisely because it never stores or transmits the password anywhere other than the interactive terminal session.

This satisfies §41's requirement for an explicit decision (yes, a super admin path is provided) without the specific risk (hardcoded/env-committed credentials) the brief warns against.

---

## 26. Testing Strategy

**Framework:** Pest. Test database: SQLite in-memory where feasible for speed; MySQL where JSON/enum-specific behavior matters (not applicable to Phase 1's schema, which uses plain columns only).

### Unit tests (`tests/Unit/Domains/Auth/`)
- `UserPolicyTest` — every method in §13, across role combinations, including same-restaurant vs. cross-restaurant target.
- `AssignRoleActionTest` — the full assignable-roles matrix (§16) as a dataset; self-assignment rejection; cross-restaurant rejection.
- `UpdateUserStatusActionTest` — self-deactivation rejection; deactivating a `super_admin` as non-super-admin rejection; session rows actually deleted on deactivation.
- `RegisterStaffDTOTest` — construction/validation of the DTO shape.

### Feature tests (`tests/Feature/Domains/Auth/`)
- **Login:** valid credentials succeed; wrong password fails generically; unknown email fails with the same generic message; inactive account fails with the same generic message (§23); soft-deleted account fails with the same generic message; rate limit trips after repeated failures; session ID changes after successful login (regeneration).
- **Logout:** session invalidated; subsequent authenticated request redirects to login.
- **Password reset:** valid request issues a resettable token (assert via the notification fake, not a real mail send); invalid/expired token rejected; successful reset allows login with the new password and not the old one.
- **Forced password change:** a freshly provisioned user (`password_changed_at = null`) is redirected to the password-update view on first authenticated request; after updating, `password_changed_at` is set and the redirect no longer occurs.
- **Staff provisioning:** authorized admin creates staff successfully; unauthorized role receives 403; invalid role name rejected by validation; password is hashed, never stored/observable in plaintext.
- **Role assignment:** admin assigns `manager`/`cashier`/`waiter`/`kitchen_staff` successfully; admin attempting to assign `admin` or `super_admin` is rejected; nobody can assign a role to themselves; cross-restaurant assignment rejected.
- **Cross-restaurant staff visibility:** admin from restaurant X cannot view/edit/deactivate/assign a role to a user from restaurant Y (403 in every case).

### RBAC matrix tests (dataset-driven, §30)

Pest `dataset()` iterating every (role × permission) pair from the §11 matrix, asserting `$user->can($permission)` matches the table exactly — this is the single source of truth for "did we implement the matrix correctly," separate from (and faster than) the smaller set of full-HTTP-route feature tests above, which spot-check that the matrix is actually wired into real routes.

### Coverage goals (Phase 1 slice of the Master Plan's overall targets)
- `UserPolicy`, `AssignRoleAction`, `UpdateUserStatusAction`: 100% of their branching logic (this is exactly the kind of security-critical logic the Master Plan's ≥85–90% targets are aimed at).
- Overall Phase 1 code: ≥ 85%.

---

## 27. Quality / Static Analysis

Run (assuming Phase 0 established these — verified, not re-established, per §4):

```bash
./vendor/bin/pint
./vendor/bin/phpstan analyse    # only if Larastan/PHPStan config exists from Phase 0
./vendor/bin/pest
npm run build
```

If Pint/PHPStan configuration is absent, this is logged as a Phase 0 gap (§33) rather than Phase 1 establishing house-wide tooling standards as a side effect. Pest, by contrast, is a hard Phase 1 blocker if missing (§4) — Phase 1 cannot be verified done without it.

---

## 28. Ordered Implementation Tasks

Execution order mirrors the brief's §63 sequence, consolidated into discrete, verifiable units. Each task assumes all earlier tasks are complete.

**P1‑T01 — Audit existing project & confirm Git safety**
- *Purpose:* Establish real ground truth before any change (§3.2).
- *Files affected:* none (read-only).
- *Dependencies:* none.
- *Implementation details:* Run every command in §3.2's table; run `git status`/`git branch`/`git log -n 5`; if uncommitted changes exist, do not touch them — recommend a checkpoint commit before proceeding.
- *Validation:* audit findings documented; no destructive git commands executed.
- *Expected result:* A written reconciliation of §4's assumption table against reality, with any gaps flagged per §59's process.

**P1‑T02 — Verify Phase 0 foundation dependencies**
- *Purpose:* Confirm every item in §4 is actually present.
- *Files affected:* none, or minimal scaffolding creation only for genuinely missing structural folders/providers (§4).
- *Dependencies:* P1‑T01.
- *Implementation details:* Cross-check `app/Domains`, `app/Shared`, `DomainServiceProvider`, Bootstrap 5/Vite, Pest, localization, `config/rms.php`, quality tooling.
- *Validation:* every §4 row marked present/gap-flagged.
- *Expected result:* No Phase 1 work proceeds against an undocumented assumption.

**P1‑T03 — Verify/install required packages**
- *Purpose:* Confirm `laravel/fortify`, `spatie/laravel-permission` installed (and `spatie/laravel-translatable` present from Phase 0, unused here but noted).
- *Files affected:* `composer.json`, `composer.lock`.
- *Dependencies:* P1‑T01.
- *Implementation details:* Install only what's missing; do not downgrade or reinstall anything already correctly present; confirm Laravel 12 compatibility of resolved versions.
- *Validation:* `composer show laravel/fortify spatie/laravel-permission`.
- *Expected result:* Both packages available, correct versions.

**P1‑T04 — Create `Domains/Auth/Providers/FortifyServiceProvider`**
- *Purpose:* Own Fortify's route/view/action bindings (§6/§7) in a domain-scoped provider rather than the default `app/Providers/FortifyServiceProvider`.
- *Files affected:* `app/Domains/Auth/Providers/FortifyServiceProvider.php`; registration in `DomainServiceProvider`.
- *Dependencies:* P1‑T03.
- *Implementation details:* Configure the §7 feature toggles; bind the four custom views; register the login rate limiter (verify Fortify's own default is adequate before adding a redundant one).
- *Validation:* `php artisan route:list --name=login` shows the expected route pointing at our custom view.
- *Expected result:* Fortify boots with RMS-specific configuration, domain-scoped.

**P1‑T05 — Confirm/relocate `User` model to `app/Shared/Models/User.php`**
- *Purpose:* Single shared identity model per Master Plan's cross-domain reference need.
- *Files affected:* `app/Shared/Models/User.php` (moved or confirmed in place), `config/auth.php` (`providers.users.model`), any existing references.
- *Dependencies:* P1‑T02.
- *Implementation details:* If Phase 0 already placed it correctly, do nothing beyond verification; if not, move it deliberately and update every reference — do not move blindly per §11's explicit warning.
- *Validation:* `php artisan tinker` → `App\Shared\Models\User::first()` resolves without error; `config('auth.providers.users.model')` points correctly.
- *Expected result:* One canonical `User` class location, correctly wired into the auth config.

**P1‑T06 — Add `HasRoles`, `SoftDeletes`, explicit `$fillable` to `User`**
- *Purpose:* Wire RBAC trait, soft-delete support, mass-assignment protection (§23).
- *Files affected:* `app/Shared/Models/User.php`.
- *Dependencies:* P1‑T05.
- *Implementation details:* `$fillable` exactly as listed in §23 — `password`/`is_active`/`password_changed_at` explicitly excluded.
- *Validation:* attempting `User::create(['is_active' => true, ...])` from a generic mass-assignment path does not set `is_active` unless the field is added to `$fillable` deliberately (it isn't).
- *Expected result:* Model ready for RBAC and safe against accidental mass assignment.

**P1‑T07 — Create `xxxx_add_rms_fields_to_users_table` migration**
- *Purpose:* Add §8's column set.
- *Files affected:* one new migration file.
- *Dependencies:* P1‑T05.
- *Implementation details:* All columns nullable except `locale`/`is_active` (defaulted); no FK constraints on `restaurant_id`/`branch_id`; indexes per §24.
- *Validation:* `php artisan migrate` succeeds; `php artisan migrate:status` shows it applied; `describe users` (or Laravel's schema inspection) shows every expected column.
- *Expected result:* `users` table matches §8 exactly.

**P1‑T08 — Publish & run Spatie permission migrations; configure guard**
- *Purpose:* Stand up the five Spatie tables.
- *Files affected:* `config/permission.php`, new migration files (vendor-published).
- *Dependencies:* P1‑T03, P1‑T07.
- *Implementation details:* `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --tag="permission-migrations"`; confirm `config/permission.php`'s default guard is `web`.
- *Validation:* `php artisan migrate:status` shows all five Spatie tables applied.
- *Expected result:* RBAC schema ready.

**P1‑T09 — Register Spatie middleware aliases in `bootstrap/app.php`**
- *Purpose:* Make `role`/`permission`/`role_or_permission` usable on routes (Laravel 12-specific wiring — no `Kernel.php`).
- *Files affected:* `bootstrap/app.php`.
- *Dependencies:* P1‑T08.
- *Implementation details:* Register aliases inside `->withMiddleware()`.
- *Validation:* a throwaway route protected by `permission:view-users` returns 403 for an unpermitted user in a smoke test.
- *Expected result:* Middleware aliases functional.

**P1‑T10 — Build `RolePermissionSeeder`**
- *Purpose:* Seed the full §11 catalog and matrix.
- *Files affected:* `database/seeders/RolePermissionSeeder.php`.
- *Dependencies:* P1‑T08.
- *Implementation details:* Per §25 exactly — cache-forget, `findOrCreate` for every permission/role, `syncPermissions()` per the matrix, no assignment for `super_admin`.
- *Validation:* run twice consecutively; second run produces no errors and no duplicate rows; `Role::findByName('waiter')->permissions->pluck('name')` matches §11 exactly.
- *Expected result:* Deterministic, idempotent RBAC seed.

**P1‑T11 — Register `Gate::before` super-admin bypass**
- *Purpose:* Implement B7.
- *Files affected:* `app/Domains/Auth/Providers/AuthServiceProvider.php`.
- *Dependencies:* P1‑T10.
- *Implementation details:* `Gate::before(fn ($user, $ability) => $user->hasRole('super_admin') ? true : null)`.
- *Validation:* a `super_admin` user passes every permission check in §11's matrix, including ones no role has been explicitly granted.
- *Expected result:* Super admin bypass confirmed.

**P1‑T12 — Build `rms:create-super-admin` Artisan command**
- *Purpose:* Safe first-admin provisioning (§25).
- *Files affected:* `app/Console/Commands/CreateSuperAdminCommand.php` (or domain-scoped equivalent if Phase 0 established a console-command convention under `Domains/`).
- *Dependencies:* P1‑T11.
- *Implementation details:* Interactive prompts, `Password::defaults()` validation, idempotency guard (refuse if a `super_admin` already exists).
- *Validation:* running it twice — second run refuses with a clear message.
- *Expected result:* One safe way to create the first root account, in any environment.

**P1‑T13 — Build `UserRepositoryInterface` / `EloquentUserRepository`**
- *Purpose:* Per §17's narrow scope.
- *Files affected:* `app/Domains/Auth/Repositories/UserRepositoryInterface.php`, `EloquentUserRepository.php`; binding in `AuthServiceProvider`.
- *Dependencies:* P1‑T06.
- *Implementation details:* Exactly the three methods listed in §17 — no more.
- *Validation:* unit test against a seeded set of users across two different `restaurant_id`s confirms `paginateForRestaurant` scopes correctly.
- *Expected result:* Repository ready for the staff-management UI.

**P1‑T14 — Build `RegisterStaffDTO`**
- *Purpose:* Per §17.
- *Files affected:* `app/Domains/Auth/DTOs/RegisterStaffDTO.php`.
- *Dependencies:* none beyond P1‑T02 (base DTO convention, if any).
- *Implementation details:* Readonly properties per §17's field list; `fromArray()`/`toArray()`.
- *Validation:* unit test round-trips a representative payload.
- *Expected result:* Typed contract ready for the provisioning Action.

**P1‑T15 — Build `RegisterStaffAction`**
- *Purpose:* Per §14.
- *Files affected:* `app/Domains/Auth/Actions/RegisterStaffAction.php`.
- *Dependencies:* P1‑T13, P1‑T14, P1‑T16 (Policy) — implemented together with T16/T18 as a cohesive unit if more efficient, but listed here per the brief's order.
- *Implementation details:* DB transaction; hash password; `password_changed_at = null`; assign role via the same assignable-roles guard as `AssignRoleAction`; dispatch `StaffAccountCreated`.
- *Validation:* feature test — see §26.
- *Expected result:* Working staff provisioning use case.

**P1‑T16 — Build `AssignRoleAction`**
- *Purpose:* Per §16.
- *Files affected:* `app/Domains/Auth/Actions/AssignRoleAction.php`.
- *Dependencies:* P1‑T11.
- *Implementation details:* Hard-coded assignable-roles matrix; self-assignment guard; same-restaurant guard; transactional; dispatches `UserRoleChanged`.
- *Validation:* the full dataset test from §26.
- *Expected result:* Escalation-proof role assignment.

**P1‑T17 — Build `UpdateUserStatusAction`**
- *Purpose:* Per §15.
- *Files affected:* `app/Domains/Auth/Actions/UpdateUserStatusAction.php`.
- *Dependencies:* P1‑T06.
- *Implementation details:* Session-row deletion on deactivation; dispatches `UserStatusChanged`; self-deactivation and outranking-target guards.
- *Validation:* feature test confirms a deactivated user's prior session is actually gone (subsequent request with the old session cookie is unauthenticated).
- *Expected result:* Immediate, verified deactivation.

**P1‑T18 — Configure `Fortify::authenticateUsing()` and the `Login` event listener**
- *Purpose:* Per §6/§23 — inactive/soft-deleted rejection, generic failure message, `last_login_at` tracking.
- *Files affected:* `Domains/Auth/Providers/FortifyServiceProvider.php` (closure), `Domains/Auth/Listeners/UpdateLastLoginAt.php`, registration against `Illuminate\Auth\Events\Login`.
- *Dependencies:* P1‑T04, P1‑T07.
- *Implementation details:* As described in §6 and §23 exactly, including the deliberate choice not to leak "account inactive" at login time.
- *Validation:* feature tests in §26's Login block.
- *Expected result:* Correct, information-safe authentication gate.

**P1‑T19 — Configure `Fortify::updatePasswordsUsing()` with `UpdateUserPasswordAction`**
- *Purpose:* Per §14/B10 — sets `password_changed_at`.
- *Files affected:* `Domains/Auth/Actions/UpdateUserPasswordAction.php`, binding in `FortifyServiceProvider`.
- *Dependencies:* P1‑T04, P1‑T07.
- *Implementation details:* Implements `UpdatesUserPasswords`; delegates validation to Fortify defaults; sets timestamp on success.
- *Validation:* feature test — forced-change flow in §26.
- *Expected result:* One action serving both voluntary and forced password changes.

**P1‑T20 — Build `EnsureUserIsActive` middleware**
- *Purpose:* Defense-in-depth backstop per §15.
- *Files affected:* `app/Domains/Auth/Http/Middleware/EnsureUserIsActive.php`; registered as an alias in `bootstrap/app.php`; applied to the authenticated route group.
- *Dependencies:* P1‑T17.
- *Implementation details:* Checks `is_active` every request; force-logout + redirect with the informative (non-generic — see §23) message if false.
- *Validation:* manually flip `is_active` to false mid-session in a test and confirm the next request is rejected.
- *Expected result:* No path for a deactivated user to keep using an existing session.

**P1‑T21 — Build `UserPolicy`**
- *Purpose:* Per §13.
- *Files affected:* `app/Domains/Auth/Policies/UserPolicy.php`; registered in `AuthServiceProvider`.
- *Dependencies:* P1‑T11.
- *Implementation details:* Six methods exactly as specified; restaurant-scope via raw integer comparison.
- *Validation:* the full `UserPolicyTest` dataset from §26.
- *Expected result:* Every authorization decision centralized here.

**P1‑T22 — Build `StoreStaffRequest`, `UpdateStaffRequest`, `AssignRoleRequest`**
- *Purpose:* Per §9's requirement that every mutating endpoint uses a Form Request.
- *Files affected:* `app/Domains/Auth/Http/Requests/*.php`.
- *Dependencies:* P1‑T21.
- *Implementation details:* `authorize()` delegates to the matching `UserPolicy` method; `rules()` covers every field in §17's DTO plus `role` (validated against the seeded role list).
- *Validation:* invalid payloads (bad email, weak password, unknown role) rejected with 422 and field-level messages.
- *Expected result:* No unvalidated input reaches an Action.

**P1‑T23 — Build `StaffController`**
- *Purpose:* Thin HTTP layer per §2.2 of the layered architecture.
- *Files affected:* `app/Domains/Auth/Http/Controllers/StaffController.php`.
- *Dependencies:* P1‑T15, P1‑T16, P1‑T17, P1‑T22.
- *Implementation details:* `index`, `create`, `store`, `edit`, `update`, `activate`, `deactivate`, `assignRole` — each method validates via its Form Request and delegates to exactly one Action; no business logic inline.
- *Validation:* code review confirms no conditional business logic in the controller body.
- *Expected result:* Thin, testable controller.

**P1‑T24 — Configure routes in `routes/domains/auth.php`**
- *Purpose:* Per §19/§20.
- *Files affected:* `routes/domains/auth.php`.
- *Dependencies:* P1‑T09, P1‑T20, P1‑T23.
- *Implementation details:* Staff routes exactly as tabled in §20, including `password.confirm` on the three sensitive mutations; confirm Fortify's own routes are not duplicated.
- *Validation:* `php artisan route:list` matches §19/§20 exactly, no unexpected duplicates.
- *Expected result:* Complete, correctly guarded route surface.

**P1‑T25 — Build Bootstrap 5 auth views**
- *Purpose:* Per §21.
- *Files affected:* `resources/views/auth/*.blade.php`, `resources/views/layouts/app.blade.php` (minimal), `guest.blade.php` (if missing).
- *Dependencies:* P1‑T18, P1‑T19, P1‑T24.
- *Implementation details:* Bootstrap 5 forms, CSRF, validation error display, no inline business logic, localized strings (placeholders acceptable pending P1‑T27).
- *Validation:* manual smoke test of login/forgot/reset/confirm-password/forced-change flows in a browser.
- *Expected result:* Functional, on-brand auth UI.

**P1‑T26 — Build minimal staff-management views**
- *Purpose:* Per §21.
- *Files affected:* `resources/views/staff/*.blade.php`.
- *Dependencies:* P1‑T24, P1‑T25.
- *Implementation details:* List/create/edit only; role dropdown pre-filtered client-side to the acting user's assignable-roles set (server remains the enforcement point regardless).
- *Validation:* manual smoke test as an `admin` and as a `manager` (manager sees no staff-management UI at all, per the permission matrix).
- *Expected result:* Minimal, correctly gated staff UI.

**P1‑T27 — Localization pass**
- *Purpose:* Per §22.
- *Files affected:* `lang/en/*`, `lang/ar/*` (extending whatever Phase 0 established).
- *Dependencies:* P1‑T25, P1‑T26.
- *Implementation details:* Translate every string introduced by this phase; verify authenticated-locale preference logic.
- *Validation:* manual check of both locales, including RTL rendering for Arabic.
- *Expected result:* Fully bilingual Phase 1 UI.

**P1‑T28 — Build Events + `LogAuthActivity` listener**
- *Purpose:* Per §18.
- *Files affected:* `app/Domains/Auth/Events/*.php`, `app/Domains/Auth/Listeners/LogAuthActivity.php`.
- *Dependencies:* P1‑T15, P1‑T16, P1‑T17.
- *Implementation details:* Three events exactly as specified; listener writes structured, secret-free log lines only.
- *Validation:* unit test confirms no password/token ever appears in a dispatched event's payload.
- *Expected result:* Phase 11's audit-log integration point is ready without a premature subsystem.

**P1‑T29 — Security pass**
- *Purpose:* Consolidated verification of §23 in full.
- *Files affected:* `config/session.php`, `.env.example`, review of `$fillable` across the model.
- *Dependencies:* all of the above.
- *Implementation details:* Walk every row of §23's table and confirm it's actually true of the built system, not just planned.
- *Validation:* checklist sign-off.
- *Expected result:* No open item from §23 remains unverified.

**P1‑T30 — Unit tests**
- *Purpose:* Per §26.
- *Files affected:* `tests/Unit/Domains/Auth/*`.
- *Dependencies:* corresponding implementation tasks above.
- *Implementation details:* as listed in §26.
- *Validation:* `./vendor/bin/pest --filter=Domains\\Auth` green.
- *Expected result:* Business-logic correctness locked in.

**P1‑T31 — Feature tests**
- *Purpose:* Per §26.
- *Files affected:* `tests/Feature/Domains/Auth/*`.
- *Dependencies:* P1‑T30 and all implementation tasks.
- *Implementation details:* as listed in §26, including cross-restaurant cases.
- *Validation:* full HTTP-level behavior confirmed green.
- *Expected result:* End-to-end confidence in the auth/RBAC surface.

**P1‑T32 — RBAC matrix dataset tests**
- *Purpose:* Per §26/§30.
- *Files affected:* `tests/Unit/Domains/Auth/PermissionMatrixTest.php` (or equivalent).
- *Dependencies:* P1‑T10 (seeder).
- *Implementation details:* Dataset iterates §11's full table.
- *Validation:* 100% match between seeded reality and documented matrix.
- *Expected result:* Matrix drift becomes immediately visible in CI for every future phase that adds a permission.

**P1‑T33 — Quality gates**
- *Purpose:* Per §27.
- *Files affected:* none (verification only) or minor style fixes.
- *Dependencies:* all above.
- *Implementation details:* Run Pint, PHPStan (if applicable), full Pest suite, `npm run build`.
- *Validation:* all green.
- *Expected result:* Merge-ready.

**P1‑T34 — Final Definition-of-Done verification**
- *Purpose:* Close the phase.
- *Files affected:* none.
- *Dependencies:* P1‑T33.
- *Implementation details:* Walk §31's checklist line by line against the real system.
- *Validation:* every line checked.
- *Expected result:* Phase 1 formally complete; Phase 2 may begin.

---

## 29. Verification Commands

```bash
php artisan about
php artisan migrate:status
php artisan route:list --name=login
php artisan route:list --name=password
php artisan route:list --path=staff
php artisan config:clear
php artisan config:cache
./vendor/bin/pest
./vendor/bin/pint --test
./vendor/bin/phpstan analyse    # only if configured in Phase 0
npm run build
```

Do not run `composer create-project`, `laravel new`, `git reset --hard`, `git clean -fd`, or any destructive command — none of these belong in Phase 1's verification surface (§57/§64).

---

## 30. RBAC Test Matrix

Full ✓/— matrix reproduced from §11 for direct use as the Pest dataset source of truth:

| Permission | super_admin | admin | manager | cashier | waiter | kitchen_staff |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| view-users | ✓ | ✓ | — | — | — | — |
| manage-users | ✓ | ✓ | — | — | — | — |
| assign-roles | ✓ | ✓ | — | — | — | — |
| view-restaurant | ✓ | ✓ | — | — | — | — |
| manage-restaurant | ✓ | ✓ | — | — | — | — |
| manage-branches | ✓ | ✓ | — | — | — | — |
| view-tables | ✓ | ✓ | ✓ | — | ✓ | — |
| manage-tables | ✓ | ✓ | ✓ | — | — | — |
| view-menu | ✓ | ✓ | ✓ | — | ✓ | ✓ |
| manage-menu | ✓ | ✓ | ✓ | — | — | — |
| view-orders | ✓ | — | ✓ | ✓ | ✓ | ✓ |
| create-orders | ✓ | — | — | — | ✓ | — |
| update-orders | ✓ | — | ✓ | — | ✓ | ✓ |
| cancel-orders | ✓ | — | ✓ | — | — | — |
| record-payment | ✓ | — | — | ✓ | — | — |
| view-reports | ✓ | ✓ | ✓ | — | — | — |
| manage-settings | ✓ | ✓ | — | — | — | — |

Additional non-permission-matrix authorization behaviors to test explicitly (not expressible as a simple ✓/— grid):

| Scenario | Expected |
|---|---|
| admin assigns `manager` to a user in their own restaurant | Allowed |
| admin assigns `admin` to anyone | Denied |
| admin assigns `super_admin` to anyone | Denied |
| admin assigns any role to a user in a different restaurant | Denied |
| any user assigns a role to themselves | Denied |
| admin deactivates a `manager` in their own restaurant | Allowed |
| admin deactivates a `super_admin` | Denied |
| admin deactivates themselves | Denied |
| super_admin performs any action in §11's matrix | Always allowed (bypass) |
| inactive user attempts login with correct password | Denied, generic message |
| soft-deleted user attempts login with correct password | Denied, generic message |
| deactivated user's existing session makes a subsequent request | Rejected, session gone |

---

## 31. Definition of Done

- [ ] Audit (P1‑T01/T02) completed and documented; every Phase 0 dependency confirmed or gap-flagged.
- [ ] `users` table has exactly the columns in §8, correctly typed and indexed.
- [ ] Spatie's five tables exist; guard is `web`.
- [ ] Six roles seeded; §11's full permission catalog seeded; role-permission assignments match §11 exactly.
- [ ] `super_admin` bypass confirmed via `Gate::before`, not via explicit permission rows.
- [ ] `rms:create-super-admin` command works, is idempotent, and never stores a password outside the interactive prompt.
- [ ] Login/logout/password-reset/password-confirmation work end-to-end using the custom Bootstrap 5 views.
- [ ] Inactive and soft-deleted accounts cannot log in; both fail with the same generic message as a wrong password.
- [ ] Newly provisioned staff are forced through a password change before reaching any other authenticated page.
- [ ] `RegisterStaffAction`, `AssignRoleAction`, `UpdateUserStatusAction` exist, are the only code paths that perform their respective operations, and each independently re-verifies its own authorization invariant (not solely relying on the Policy/Form Request layer).
- [ ] Privilege escalation is structurally impossible per the §16 matrix (verified by P1‑T32/§30's scenario table), not just discouraged by convention.
- [ ] Deactivating a user kills their existing session immediately (verified by test), with `EnsureUserIsActive` as a working backstop.
- [ ] `UserPolicy` is the sole place entity-specific auth decisions are made; no scattered `if ($user->role === ...)` exists anywhere in the codebase.
- [ ] `StaffAccountCreated`, `UserRoleChanged`, `UserStatusChanged` fire correctly and are logged (not yet audit-table-persisted — confirmed as the intended Phase 1 boundary).
- [ ] All auth/staff UI strings exist in both `lang/en` and `lang/ar`, and RTL renders correctly.
- [ ] `$fillable` on `User` excludes `password`, `is_active`, `password_changed_at`.
- [ ] Full Pest suite (unit + feature + RBAC matrix dataset) is green.
- [ ] Pint (and PHPStan, if established) pass with no new violations.
- [ ] No Phase 2+ functionality (Restaurant/Branch/Table/Menu/QR/Orders/Kitchen/Payment/Reporting/full Admin Panel) exists anywhere in the diff.
- [ ] No forbidden dependency was introduced (Livewire/Vue/React/Inertia/Tailwind-as-primary-framework/mandatory Redis).
- [ ] Git history is clean — no destructive commands were run; a checkpoint commit exists at the start of Phase 1 work if the repo had prior uncommitted changes.

---

## 32. Expected Final File Tree

```
app/
├── Console/
│   └── Commands/
│       └── CreateSuperAdminCommand.php                 [created]
├── Domains/
│   └── Auth/
│       ├── Actions/
│       │   ├── RegisterStaffAction.php                 [created]
│       │   ├── AssignRoleAction.php                    [created]
│       │   ├── UpdateUserStatusAction.php               [created]
│       │   └── UpdateUserPasswordAction.php              [created]
│       ├── DTOs/
│       │   └── RegisterStaffDTO.php                     [created]
│       ├── Events/
│       │   ├── StaffAccountCreated.php                  [created]
│       │   ├── UserRoleChanged.php                      [created]
│       │   └── UserStatusChanged.php                    [created]
│       ├── Listeners/
│       │   ├── LogAuthActivity.php                      [created]
│       │   └── UpdateLastLoginAt.php                    [created]
│       ├── Http/
│       │   ├── Controllers/
│       │   │   └── StaffController.php                  [created]
│       │   ├── Middleware/
│       │   │   └── EnsureUserIsActive.php                [created]
│       │   └── Requests/
│       │       ├── StoreStaffRequest.php                 [created]
│       │       ├── UpdateStaffRequest.php                 [created]
│       │       └── AssignRoleRequest.php                  [created]
│       ├── Policies/
│       │   └── UserPolicy.php                            [created]
│       ├── Providers/
│       │   ├── AuthServiceProvider.php                    [created or extended]
│       │   └── FortifyServiceProvider.php                 [created]
│       └── Repositories/
│           ├── UserRepositoryInterface.php                [created]
│           └── EloquentUserRepository.php                 [created]
├── Providers/
│   └── DomainServiceProvider.php                          [extended — registers Auth's providers]
└── Shared/
    └── Models/
        └── User.php                                        [confirmed in place / relocated + extended]

bootstrap/
└── app.php                                                  [extended — middleware aliases]

config/
├── auth.php                                                 [verified]
├── permission.php                                            [published, verified]
└── fortify.php                                               [published, feature flags set]

database/
├── migrations/
│   ├── xxxx_xx_xx_add_rms_fields_to_users_table.php          [created]
│   └── xxxx_xx_xx_create_permission_tables.php                [published from Spatie]
└── seeders/
    └── RolePermissionSeeder.php                               [created]

resources/
├── lang/
│   ├── en/ (extended with auth/staff strings)
│   └── ar/ (extended with auth/staff strings)
└── views/
    ├── layouts/
    │   ├── app.blade.php                                       [created or minimally extended]
    │   └── guest.blade.php                                     [confirmed present / created]
    ├── auth/
    │   ├── login.blade.php                                     [created]
    │   ├── forgot-password.blade.php                            [created]
    │   ├── reset-password.blade.php                             [created]
    │   └── confirm-password.blade.php                            [created]
    └── staff/
        ├── index.blade.php                                       [created]
        ├── create.blade.php                                       [created]
        └── edit.blade.php                                          [created]

routes/
└── domains/
    └── auth.php                                                    [created or extended]

tests/
├── Unit/Domains/Auth/
│   ├── UserPolicyTest.php
│   ├── AssignRoleActionTest.php
│   ├── UpdateUserStatusActionTest.php
│   ├── RegisterStaffDTOTest.php
│   └── PermissionMatrixTest.php
└── Feature/Domains/Auth/
    ├── LoginTest.php
    ├── LogoutTest.php
    ├── PasswordResetTest.php
    ├── ForcedPasswordChangeTest.php
    ├── StaffProvisioningTest.php
    ├── RoleAssignmentTest.php
    └── CrossRestaurantAuthorizationTest.php

Untouched (explicitly out of scope):
Domains/Restaurant/, Domains/Menu/, Domains/QRSession/, Domains/Orders/,
Domains/Kitchen/, Domains/Payment/, Domains/Reporting/ — all remain empty/absent.
```

---

## 33. Risks / Possible Conflicts

| Risk | Impact | Likelihood | Mitigation |
|---|---|---|---|
| Phase 0 didn't actually establish something this plan assumes (Bootstrap/Vite, Pest, domain scaffolding) | High (blocks Phase 1 entirely) | Medium, since no real audit has occurred yet in this session | P1‑T01/T02 surface this immediately, before any Phase 1-specific code is written; treated as a documented gap, not silently patched |
| Fortify version resolved by Composer behaves slightly differently from the exact route/feature names assumed here (package APIs shift across minor versions) | Medium | Low–Medium | P1‑T04/T24 explicitly re-verify actual registered routes via `route:list` rather than trusting this document's route names blindly |
| Spatie guard mismatch (e.g., project already has an `api` guard default) | Medium | Low | P1‑T08 explicitly checks `config('permission.php')`'s default guard before seeding |
| Seeding the full future permission catalog (B8) is later judged premature by the product owner | Low (easy to reverse — it's just seed data) | Low | Flagged explicitly in §34 for sign-off |
| Forced password-change UX (B5) is judged too much friction for a small restaurant's operational reality | Low–Medium | Low–Medium | Flagged in §34; the alternative (invitation email) is a straightforward swap of `RegisterStaffAction`'s password-generation step, not a structural change |
| `restaurant_id`/`branch_id` without FK constraints allows orphaned values to be written before Phase 2 exists | Low (no operational data yet — no orders/tables reference these values in Phase 1) | Low | Phase 2's migration adds the constraint retroactively; Phase 1's own code never writes an arbitrary, unvalidated value into these columns (only `RegisterStaffAction`/`rms:create-super-admin` write them, and only from trusted server-side logic) |
| Two-factor deferral (B4) later requires urgent retrofit under time pressure | Low | Low | Fortify's 2FA feature is additive; no Phase 1 decision blocks turning it on later |
| Session-row deletion for deactivation assumes `SESSION_DRIVER=database` in every environment | Medium (silently no-ops under a different driver) | Low, since this is a stated Phase 0/Master Plan assumption | `EnsureUserIsActive` middleware (§15) is the backstop specifically because it does **not** depend on the session driver |

---

## 34. Decisions Requiring Approval

The following are genuine judgment calls made in this plan that a product owner could reasonably want to override. Everything **not** listed here is considered a standard Laravel/architectural implementation detail the Developer Agent may proceed with directly.

1. **Email verification disabled (B3).** Alternative: enable it anyway as a lightweight extra confirmation step even for admin-provisioned accounts.
2. **Two-factor authentication deferred entirely (B4).** Alternative: require it at least for `super_admin`/`admin` roles from day one, given they hold the most sensitive capabilities.
3. **Forced password change on first login rather than an invitation-email flow (B5).** Alternative: build the invitation-link flow instead, accepting the added dependency on mail deliverability being solid from day one.
4. **Full future permission catalog seeded now, unenforced until each domain ships (B8).** Alternative: seed only Phase 1's three enforced permissions now, and let each later phase own adding its own permissions to the seeder incrementally.
5. **Admin's permission set excludes `view-orders`/`record-payment` (§11).** Alternative: grant admin blanket visibility into all operational data as a matter of restaurant-owner expectation, even before those modules exist.
6. **No direct per-user permission overrides in Phase 1 (§9).** Alternative: enable Spatie's direct-permission capability now, even without an immediate UI for it, in case an early real-world exception arises before a later phase would otherwise add it.
7. **`rms:create-super-admin` as an interactive-only command, no `.env`-seeded fallback even for local development convenience.** Alternative: allow an `.env`-driven local-only super admin for faster local onboarding, clearly gated to non-production.

---

## Appendix A — Developer Agent Safety Rules (carried forward verbatim in spirit from the brief)

**Never:**
Create a second Laravel project · reinstall Laravel · delete the existing project · reinitialize Git · reset user changes · introduce Livewire, Vue, React, or Inertia · introduce Tailwind as the application's UI framework · introduce Redis as a mandatory dependency · implement Restaurant, Branch, Table, QR Session, Menu, Orders, Kitchen, Payment, or Reporting functionality · build the complete Admin Panel · create unnecessary repositories, base classes, or events · put business logic inside controllers · trust frontend-only authorization · skip tests · ignore existing project code · silently change architecture · install packages without justification.

**Always:**
Inspect first (§3) · preserve existing valid work · follow Laravel 12 conventions (including the `bootstrap/app.php`-based middleware registration, not `Kernel.php`) · follow the Phase 0 architecture · use server-side authorization as the source of truth · validate all user input via Form Requests · protect sensitive fields from mass assignment · test security boundaries explicitly, not incidentally · document any deviation from this plan per §59's process before implementing it.

---

## Appendix B — Phase Boundary

At the close of Phase 1, the system provides exactly this chain, and nothing further:

```
Staff → Login → Authenticated Session → Role → Permissions → Policies → (ready for) Authorized Future Domain Operations
```

Phase 2 — Restaurant / Branch / Table Management — begins only after §31's Definition of Done is fully checked. Phase 1 must not, under any circumstance documented in this plan, reach into Phase 2's territory.
