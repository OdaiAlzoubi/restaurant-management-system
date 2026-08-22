# Phase 4 Implementation Plan — QR Table & Customer Session Management
## Restaurant Management System (RMS)

**Stack:** Laravel 12, PHP 8.2+, MySQL 8, Blade, Bootstrap 5, Vanilla JS, Vite, Pest, Laravel Fortify, spatie/laravel-permission, spatie/laravel-translatable, simplesoftwareio/simple-qrcode
**Status:** Planning only — no application code, migrations, models, controllers, Blade files, or tests generated, per instructions.
**Builds on:** the Master RMS Implementation Plan, Phase 1 (Auth & RBAC), Phase 2 (Restaurant/Branch/Table/QR), and Phase 3 (Menu Management) plans already delivered. This document's single most important job is reconciling Phase 4's brief against what Phase 2 **already built** — see §3/§5/§6 before anything else.

---

## 1. Executive Summary

The single most consequential fact this plan establishes: **Phase 2 already built the entire permanent QR layer** — token generation, storage, the public `/t/{qrToken}` route, image generation/download, regeneration, its permission, and its event. Phase 4's brief describes evaluating UUID vs. ULID vs. signed tokens, choosing a route path, and deciding whether regeneration should invalidate active sessions — all of these were already decided, with reasoning, in the Phase 2 plan. Re-deciding them here would be exactly the "silently redesign previous phases" failure mode this brief repeatedly warns against. So Phase 4's real, narrower job is:

1. **Reuse** Phase 2's QR layer completely unchanged (route, token, image, regeneration, permission).
2. **Add** the genuinely new thing: a temporary, anonymous, database-backed **Customer Session** — modeled as its own domain (`Domains/QRSession`, a name reserved for this exact purpose since Phase 2), with a cookie-delivered, hashed bearer token that is structurally distinct from the QR token's public, plaintext, non-secret design.
3. **Modify, minimally and explicitly, exactly one Phase 2 file** — `QrResolutionController` — so that the "valid, active table" branch of its existing logic creates or joins a session instead of showing a static placeholder. The route itself, its name, its rate limiter, and every other branch of that controller's behavior are untouched.
4. **Reuse Phase 3's menu-rendering logic and view completely unchanged**, reached through a new session-gated route.

Phase 4 resolves one non-obvious technical problem the brief doesn't spell out but that falls directly out of its own two mandatory decisions: choosing a **hashed** session token (§9) makes it *impossible* to hand the identical raw token to a second device joining an existing session (a hash can't be reversed) — yet Phase 4 also decides (§11) that a table should have **one shared session**, not one session per device. §11.4 shows exactly how this is resolved (a small second table, `customer_session_tokens`), and why it's the correct, minimal answer rather than over-engineering.

---

## 2. Phase Objective

By the end of Phase 4:

- Scanning a table's existing, unchanged QR code either lands the customer in a valid session and their existing Phase 3 menu, or shows a precise, correct reason why not (invalid token, table unavailable, branch unavailable) — reusing Phase 2's existing branching exactly.
- A customer session is anonymous (no account, no email, no password, no Laravel-Auth user), server-side authoritative, expiring, closable, and structurally incapable of resolving to the wrong table or branch.
- Four phones at one table share one session (one "tab"), each with its own revocable credential — not four independent sessions.
- Staff with the *existing* `view-tables`/`manage-tables` permissions (no new permission is added) can see a table's active session and close it.
- Concurrent scans of the same table cannot create two competing active sessions — prevented by a row lock, not an application-level check.
- Nothing from Phase 5 onward (orders, cart, kitchen, waiter, payment) exists anywhere in the diff, and Phases 0–3 remain fully intact and passing.

---

## 3. Previous Phase Audit

No live repository was available to inspect in this session. Unlike Phase 1 (written against the Master Plan's assumptions) and Phase 2/3 (written against those same assumptions plus each other), **Phase 4 has an unusually strong source of truth available: the actual Phase 2 and Phase 3 plans delivered earlier in this conversation.** Those are treated here as the authoritative "existing implementation" — not re-derived from the brief's own illustrative suggestions (§7's UUID/ULID prompt, §10's `/table/{token}` example route) where they conflict with what Phase 2 actually specified and delivered.

The Developer Agent's mandatory first real action is still the literal audit below, to confirm the **real** codebase matches what these plans describe before touching anything:

| Check | Command / inspection | What it confirms for Phase 4 |
|---|---|---|
| Git state | `git status`, `git branch`, `git log -n 5` | No uncommitted work at risk |
| Dependencies | `composer.json`/`.lock` | `simplesoftwareio/simple-qrcode` present (Phase 2) — **not reinstalled** |
| `dining_tables` schema | inspect migration/model | `qr_token` VARCHAR(64) unique plaintext, `status` backed by a two-value `TableStatus` enum (`active`/`inactive` only — **not** the brief's illustrative `AVAILABLE/OCCUPIED/RESERVED/MAINTENANCE` list) |
| `QrResolutionController` | `Domains/Restaurant/Http/Controllers/QrResolutionController.php` | Confirms its exact current three-branch behavior (not-found / unavailable / placeholder) before Phase 4 modifies only the third branch |
| `routes/domains/qr.php` | inspect | Confirms `GET /t/{qrToken}` → `qr.resolve`, `throttle:qr-resolve`, unchanged in Phase 4 |
| `RegenerateTableQrAction`, `regenerate-table-qr` permission, `TableQrRegenerated` event | `Domains/Restaurant/*` | Confirms QR regeneration already exists and needs **zero** Phase 4 changes (§6.4) |
| `config/rms.php` | inspect | Confirms `qr.public_route_prefix`/`token_length`/`format` exist; Phase 4 adds a **new**, separate `qr_session.*` block, does not touch these keys |
| Menu domain | `Domains/Menu/Services/PublicMenuQueryService.php`, `resources/views/menu/public.blade.php` | Confirms the exact method signature and view-variable shape Phase 4 will call/render unchanged |
| Phase 1 RBAC | `Role::all()`, `Permission::all()` | Confirms `view-tables`/`manage-tables` are seeded and assigned exactly as Phase 1/2 documented — Phase 4 reuses them, adds nothing |
| `users`/`sessions` tables | inspect | Confirms `SESSION_DRIVER=database` (Phase 0/1 assumption) still holds — relevant because Phase 4's own customer-session mechanism is deliberately **not** built on this same table (§9) |
| Tests | run the existing Phase 1–3 suite | Confirms it is green **before** Phase 4 starts — a baseline, so any later failure is unambiguously a Phase 4 regression |

**Rule, unchanged from Phase 1–3:** anything above that doesn't match this plan's assumptions is a documented deviation (§32), not a silent redesign.

---

## 4. Assumptions

| # | Topic | Assumption |
|---|---|---|
| E1 | Session context | No live repo inspected this session; plan written against the Phase 2/3 plans as delivered in this conversation, reconciled against reality by the Developer Agent's audit (§3) |
| E2 | Phase 2's QR layer is authoritative | Where this brief's illustrative suggestions (URL shape, token type, package installation) conflict with what Phase 2 actually specified, Phase 2's decision wins — reused, not re-litigated (§6) |
| E3 | `TableStatus` has exactly two values | `active`/`inactive`, per Phase 2 — no `occupied`/`reserved`/`maintenance` exists or is added in Phase 4 (§12) |
| E4 | `SESSION_DRIVER=database` | Still Phase 0/1's baseline; irrelevant to Phase 4's own session mechanism, which uses its own table (§9) |
| E5 | No queue/Redis infrastructure exists or is introduced | Cleanup runs as a scheduled synchronous Artisan command (§25), consistent with every prior phase |

---

## 5. Existing Architecture Compatibility

### 5.1 Reused, unmodified

- **All of Phase 1:** RBAC, `Gate::before` bypass, `EnsureUserIsActive`, the `permission`/`role` middleware aliases. Phase 4 adds **zero** new permissions (§20.3) — the third domain in a row to make this call, each freshly evaluated on its own merits, not by rote.
- **Nearly all of Phase 2:** `DiningTable`/`Branch`/`Restaurant` models, `TableStatus` enum, `ResolveTableByQrTokenAction`, `TableQrTokenGenerator`, `QrCodeGeneratorService`, `RegenerateTableQrAction`, the `regenerate-table-qr` permission, `TableQrRegenerated` event, the entire `/admin/tables/{table}/qr/*` route group, `routes/domains/qr.php`, and the `GET /t/{qrToken}` route itself (name, path, and rate limiter all unchanged).
- **All of Phase 3:** `MenuCategory`/`MenuItem`, `PublicMenuQueryService::forBranch()`, and — critically — `resources/views/menu/public.blade.php` is rendered **byte-for-byte unmodified** by Phase 4's new customer route (§19).

### 5.2 The one deliberate, documented touch to a Phase 2 file

`Domains/Restaurant/Http/Controllers/QrResolutionController.php` — **modified**, not replaced. Its existing not-found and table/branch-unavailable branches (404, and the "not currently available" message) are **untouched**. Only its third branch — previously a static placeholder view — now delegates to `Domains\QRSession\Actions\HandleQrScanAction`, which creates or joins a customer session and redirects to the new customer menu route (§6.5, §14.1). No other line in this file changes. This is the direct fulfillment of a promise Phase 2 explicitly made about itself: *"The URL a restaurant prints today does not change in Phase 3 or Phase 4 — only the server-side handling behind it grows richer."*

If Phase 2's actual delivered controller doesn't cleanly expose its "is this table currently usable" check as an extractable condition, a small in-place refactor (extracting that existing inline logic into a reusable predicate) is an acceptable, minimal part of this same touch — reusing Phase 2's logic, not duplicating or rewriting it.

### 5.3 Files with zero touches, stated explicitly

`RegenerateTableQrAction`, the `regenerate-table-qr` permission, `TableQrRegenerated`, `TableQrTokenGenerator`, `QrCodeGeneratorService`, every Phase 2 migration, every Phase 3 file (including `PublicMenuQueryService` and `menu/public.blade.php`), and every Phase 1 file. Phase 4's own new capabilities live entirely in a new `Domains/QRSession` domain plus one new route file plus the one documented controller touch above.

---

## 6. QR Architecture

### 6.1 What Phase 4 does *not* re-decide

Phase 2 already justified, in detail: token type (a random opaque `Str::random(48)` string — UUID rejected as unnecessary formatting convention, **ULID explicitly rejected** because its embedded timestamp prefix is a liability for an unguessable token, signed/encrypted identifiers rejected because they'd couple every table's QR validity to `APP_KEY` rotation), storage (plaintext, deliberately — the token is meant to be publicly printed, so hashing it would add cost for no benefit), the route (`GET /t/{qrToken}`, explicit lookup, not implicit Eloquent binding, to keep the security-sensitive public lookup fully reviewable and to avoid any risk of a route-key change leaking into authenticated admin routes), image generation (dynamic, via `simplesoftwareio/simple-qrcode`, never persisted to disk), and regeneration (admin-only, `password.confirm`-gated, overwrites the same row so old-token invalidation is automatic with zero extra bookkeeping).

None of this is revisited. Repeating it here would itself violate the brief's own "do not silently redesign previous phases" instruction, applied in the direction that actually matters: not redesigning what already exists just because this brief's illustrative examples suggest a different shape.

### 6.2 The one new architectural question Phase 2 explicitly deferred to Phase 4

Phase 2's own plan (§11) flagged this exactly: *"if an admin regenerates a table's QR while a customer is mid-session at that table, Phase 4's `qr_sessions` row should key off the table's internal `id` (immutable) once a session is established, not off the rotating `qr_token`."* Phase 4 fulfills this precisely: `customer_sessions.dining_table_id` is a foreign key to `dining_tables.id` — the table's permanent internal identity — and is set once at session creation. It is never derived from, compared against, or in any way coupled to `qr_token`. **Regenerating a table's QR therefore has zero effect on any of that table's active customer sessions** — this directly answers the brief's §29 requirement ("prefer avoiding unexpected destruction of an already-active customer session") not as a new design choice but as the natural, already-guaranteed consequence of how the two systems were kept decoupled from the start.

### 6.3 Route naming: explicit deviation from the brief's own suggestion

§10 of this brief suggests `GET /table/{tableToken}` or `GET /q/{tableToken}` as possible new route designs. **Phase 4 does not create either.** The existing `GET /t/{qrToken}` (Phase 2) is reused unchanged. Introducing a second, parallel public entry point would fragment the one URL restaurants actually print on stickers, contradicting Phase 2's explicit design intent (§6.1) and creating two routes that both claim to be "the" QR landing page. This is documented here, prominently, as the clearest instance in this plan of "adapt to the actual architecture rather than the brief's illustrative example" (per §47 of the brief).

### 6.4 QR regeneration: no changes needed

`RegenerateTableQrAction`, its permission, its route, its event, and its `password.confirm` gate are all reused exactly as Phase 2 built them. Phase 4 adds nothing to this flow and confirms, via §6.2 above, that it has no interaction with the new session layer at all.

### 6.5 What Phase 4 actually adds at this boundary

One new orchestration point: `Domains\QRSession\Actions\HandleQrScanAction`, called from the one modified branch of `QrResolutionController` described in §5.2. Full detail in §15.1.

---

## 7. QR Token Security

Fully covered by Phase 2 (§12 of that plan) and reused without change: 48-character random opaque token, plaintext storage (correct for a value meant to be publicly printed and scanned — not a secret by design), unique+indexed, collision handled by a bounded retry loop against the DB's own unique constraint as final authority, no internal sequential ID ever exposed, no logging of QR *resolution* attempts (Phase 2's own deliberate no-log-noise decision, still correct). Phase 4 introduces a **second, different** token — the customer session token — with a deliberately different security treatment, covered in full in §9.3–§9.5 below because it is a genuinely different kind of secret, not a variation on this one.

---

## 8. QR Generation

Fully covered by Phase 2 (§13 of that plan) and reused without change: `simplesoftwareio/simple-qrcode` already installed, dynamic SVG preview/PNG download, no disk persistence, no AWS SDK. **No installation action is needed in Phase 4** — the Developer Agent's audit (§3) confirms the package's presence rather than re-running `composer require`. If the audit somehow finds it missing (a Phase 2 gap, not a Phase 4 concern), that is documented per §32 and escalated, not silently fixed by re-implementing Phase 2's own service.

---

## 9. Customer Session Architecture

### 9.1 Not an authenticated user, and not Laravel's own session

A customer session has no `users` row, no password, no Fortify/Laravel-Auth involvement whatsoever. It is a separate, purpose-built domain concept from the ground up — this is the direct, literal implementation of the brief's own closing conceptual model (§56): *Permanent QR Identity ≠ Temporary Customer Session ≠ Authenticated User ≠ Order.*

### 9.2 The three options, compared

| | Option 1 — Laravel browser session only | Option 2 — pure DB domain session, no cookie | **Option 3 (chosen) — hybrid: DB session, secure opaque cookie** |
|---|---|---|---|
| Server-side lifecycle/auditability | Weak — Laravel's `sessions` table has no domain semantics (no `status`, `table_id`, `expires_at` as first-class, queryable, staff-addressable fields) | Strong | Strong |
| Commingling with staff auth | **Real problem** — the same `sessions` table Phase 1 already manipulates by `user_id` for staff deactivation would now also hold anonymous customer rows, blurring a security-relevant boundary between two very different actor types | None | None |
| Credential transport after the first request | Cookie-based (fine) | **Must be the URL itself, on every request** — the token would need to persist in every subsequent link/redirect, directly creating the browser-history/`Referer`-leakage exposure §32 of this brief explicitly warns against | Cookie-based, token never appears in a URL after the initial landing redirect |
| Multi-device support (§11) | Poor fit — Laravel's session is inherently one-cookie-per-browser with no natural "join an existing session" concept | Awkward — still needs *some* transport mechanism per device | Directly supports it — see §11.4 |
| Staff "view/close a table's active session" | Hard — not naturally queryable by table/branch | Natural — plain Eloquent query | Natural — plain Eloquent query |

**Option 2 is rejected** primarily on the URL-exposure risk — it's a real security regression relative to Option 3 for a cost (avoiding a cookie) that buys nothing. **Option 1 is rejected** primarily on the commingling risk with Phase 1's staff-auth session table, plus its poor natural fit for domain-level auditability and multi-device support. **Option 3 is chosen.**

### 9.3 The session token is a genuinely different kind of secret than the QR token

| | `dining_tables.qr_token` (Phase 2) | `customer_sessions` credential (Phase 4) |
|---|---|---|
| Intended visibility | Public — printed on a sticker | Private — a bearer credential for one table's current visit |
| Storage | Plaintext (correct — hashing a public value adds cost for no benefit) | **Hashed** — this is a real secret; a DB leak must not hand out live session access |
| Transport | URL path segment (fine — not secret) | Cookie only, never a URL (§9.2) |

### 9.4 Hashing algorithm: a fast deterministic hash, not `Hash::make`/bcrypt

This is a deliberate, specific choice, not "hash it like a password." A password is looked up by an unrelated key (the user's email) and then verified via bcrypt's slow, per-hash-salted comparison — that's the right tool for a low-frequency, targeted verification. A session token, by contrast, **must itself be the lookup key** on every single authenticated customer request (`WHERE token_hash = ?`) — bcrypt cannot be used this way at all (its salting makes two hashes of the same input different, so an indexed equality lookup is impossible; the only way to "check" a bcrypt hash is to already know which row to compare it against). The correct tool here is a **fast, deterministic hash** — SHA-256 via PHP's `hash('sha256', $rawToken)` — which produces the same 64-character hex digest every time for the same input, making it directly indexable and queryable, while still being computationally infeasible to reverse.

### 9.5 Generation, entropy, comparison

`Str::random(64)` for the raw token (higher entropy than the QR token's 48 — a deliberate choice, since this credential grants live access to an active session rather than merely identifying a public, physical asset). Comparison is a plain indexed equality lookup against the stored hash — not a manual, timing-safe string comparison, because the hash lookup already happens via the database's own index, and the thing being compared (a hash of a high-entropy random value) has no exploitable timing side-channel a bcrypt-style password check is designed to guard against in the first place.

---

## 10. Session Lifecycle

### 10.1 Exactly three states — no more

`ACTIVE`, `EXPIRED`, `CLOSED` — the brief's own suggested set, confirmed sufficient. No fourth state is added. A "closed for what reason" distinction (staff-initiated now, payment-triggered later per §42) is captured by the nullable `closed_by_user_id` field (§13.1), not by additional enum values — exactly the same reasoning Phase 2 applied to keep `TableStatus` at two values rather than encoding a "reason" as a separate status.

### 10.2 Transitions

```
        create
          |
          v
       ACTIVE ------------> EXPIRED   (system: lazy check on every request, or the
          |                            scheduled cleanup sweep, Section 25)
          |
          +----------------> CLOSED   (staff, in Phase 4; system/payment-triggered
                                        reserved for a future phase, Section 10.5)
```

`EXPIRED` and `CLOSED` are both terminal — no transition leads back to `ACTIVE`. A customer whose session has expired or been closed does not "resume" it; a fresh scan creates a brand-new session row, per the active-session policy in §11.5.

### 10.3 No dedicated state machine class

Unlike the Master Plan's future `Order` (seven states, a real transition matrix, genuinely justifying `OrderStateMachine`), `CustomerSession` has exactly two outbound transitions from a single state, both terminal. A dedicated state-machine abstraction here would be applying a pattern justified by a problem two orders of magnitude more complex than the one actually in front of it — the same call Phase 2 already made for `TableStatus`. A backed `CustomerSessionStatus` enum plus a plain guard clause inside `CloseCustomerSessionAction` (§15.4) is the right-sized answer, and it does reuse the *concept* the brief asks for (if a state machine is justified, reuse the Phase 0 foundation) by explicitly concluding it isn't justified here, rather than building one and leaving it unused.

### 10.4 Natural expiration vs. manual closure vs. revocation vs. invalidation — precise distinctions

- **Natural expiration:** `expires_at` passes. Detected lazily (§10.5) or swept by the scheduled command (§25). No actor.
- **Manual closure:** a staff member (Phase 4) or, later, a payment-completion flow (documented integration point, §10.5) explicitly ends an otherwise-still-valid session. Actor recorded.
- **Revocation:** this plan treats "revocation" and "closure" as the same operation (`CloseCustomerSessionAction`) — the brief's vocabulary distinguishes them, but no Phase 4 requirement actually needs two different mechanisms with different effects. Introducing a separate "revoke" concept with no behavioral difference from "close" would be exactly the kind of unjustified duplication this project has consistently avoided.
- **Invalidation:** used here specifically for what happens to a *token* (not the session) when a device's credential is no longer honored — in Phase 4, this only happens as a side effect of the *session* being closed or expired (§15.3's validation check fails for every token pointing at that session); there is no per-device "revoke just this one phone's access while leaving the table's session open" capability in Phase 4, since nothing in the brief's scope requires it.

### 10.5 Documented integration point for Phase 8 (Payment)

`CloseCustomerSessionAction` already accepts a nullable actor and is the single legitimate path to closure. When Phase 8 (Payment) is built, a completed payment can call this exact same Action (with a null or a system-representing actor) rather than needing its own closure mechanism. This is the concrete fulfillment of the brief's §42 requirement — documented here as the seam, not implemented now.

---

## 11. Multiple Customer/Device Strategy

### 11.1 The three options, compared

| | Option A — one session per device | Option B (chosen) — one shared table session | Option C — one session + participant sub-identities |
|---|---|---|---|
| Matches how a restaurant actually bills a table | No — four independent "tabs" for one physical table is not how dining works | **Yes** — one table, one running tab, matching real-world operation | Yes, with finer-grained attribution |
| Fit with the brief's own Phase 5 compatibility model (Order belongs to CustomerSession, singular) | Poor — would need Phase 5 to invent a "combine four sessions into one bill" mechanism that doesn't otherwise exist | **Direct fit** — orders naturally accumulate against the one table session | Fits, but requires Phase 5 to also model per-participant attribution, which isn't asked for |
| Implementation complexity now | Low, but pushes real complexity onto Phase 5/8 | **Low** | Higher — a `participants` concept with no current consumer |
| Split-billing readiness | N/A (each device already "split" by construction, awkwardly) | Not present now, but **does not block adding it later** (an additive child table hung off the same session row) | Present now, speculatively |
| Security/concurrency | Simplest per-request reasoning, but see the schema problem below | Requires solving one real technical problem (§11.4) | Same problem as B, plus more surface area |

**Option B is chosen.** Option A is rejected because it would make Phase 5/8 invent table-level billing consolidation from scratch. Option C is rejected as premature — split-billing is a legitimate real feature, but nothing in this phase's scope requires it, and Option B's schema doesn't block adding it later.

### 11.2 What "one shared session" means precisely

One `customer_sessions` row represents one table's current visit. Every device that scans that table's QR while a session is active for it gets its own **credential** but is authorized against the **same underlying row** — same `expires_at`, same `status`, same eventual (Phase 5) order association.

### 11.3 The technical problem this creates, and why it's real

§9.4 already established that the session token is **hashed** at rest — a one-way transformation. If the *first* device's raw token is generated and immediately hashed for storage, the server **cannot subsequently recover that raw value** to hand to a *second* device joining the same session — there is nothing to recover; only the hash exists. A design that says "just give device 2 the same token" is not actually implementable once the (separately, correctly) decided hashing requirement is honored. This tension — shared session (§11.1) vs. hashed token (§9.4) — is not addressed by either decision in isolation; resolving it requires one more, deliberate piece of schema.

### 11.4 The resolution: a second, small table — `customer_session_tokens`

Rather than storing one token/hash directly on `customer_sessions`, each device that joins gets its **own** freshly-generated, independently-hashed token, recorded as its own row in a child table, foreign-keyed to the shared session:

```
customer_sessions (1) -------< customer_session_tokens (many)
   id, status, expires_at,          id, customer_session_id, token_hash, created_at
   dining_table_id, ...
```

When a second phone scans an already-active table: no new `customer_sessions` row is created; a new `customer_session_tokens` row **is** created, pointing at the existing session, and that device's cookie carries its own new raw token. `EnsureCustomerSession` middleware (§17) looks up a request's token by hash in `customer_session_tokens`, then reads the **joined** `customer_sessions` row for the actual status/expiry authority — the token row itself has no status of its own; the session it points to is the single source of truth for session-level state.

This is **not** a reintroduction of Option C's participant model — `customer_session_tokens` carries no name, no role, no order-attribution field, nothing beyond what's mechanically required to let multiple independently-hashed credentials resolve to one shared session. It is the minimum necessary schema to make the already-separately-justified decisions in §9.4 and §11.1 compatible with each other, not a speculative addition. The staff "view active session" screen (§20.4) surfaces this as a simple, genuinely useful "N device(s) connected" count.

### 11.5 Final active-session policy (directly answering the brief's §17)

| Scan finds... | Result |
|---|---|
| No session for this table | Create a new `customer_sessions` row + a new token row for this device |
| An `ACTIVE` session with `expires_at` still in the future | **Join** — no new session row; a new token row is added, pointing at the existing session |
| An `ACTIVE` session whose `expires_at` has already passed (stale, not yet swept — lazy expiration, §10.5/§25) | Treated as gone: flip that row to `EXPIRED` (opportunistic lazy expiry) and create a fresh new session, exactly as if none had existed |
| An `EXPIRED` or `CLOSED` session | Create a new session — expiry and closure are both final; there is no "resume" |

This directly supports Phase 5 without redesign: whichever session row is current at scan time is the one any device's subsequent order (Phase 5) will attach to, and the policy above guarantees there is never more than one `ACTIVE` session per table at a time (enforced concurrently — §11.6).

### 11.6 Concurrency: preventing two simultaneous scans from creating duplicate sessions

MySQL 8 has no partial/filtered unique index (unlike PostgreSQL), so a simple `UNIQUE(dining_table_id) WHERE status = 'active'` constraint is not available as a database-level guarantee here. The correct mechanism instead is a **row lock**: `ResolveOrCreateCustomerSessionAction` (§15.2) wraps its entire "check for an active session, then create-or-join" logic in `DB::transaction()` with `DiningTable::lockForUpdate()` acquired on the specific table row being scanned — this is the same concurrency pattern the Master Plan already established for `PlaceOrderAction` (Phase 5), reused here for the same reason. Two simultaneous scans of the **same** table serialize on that table's row lock: whichever transaction commits first creates the session; the second, once it acquires the lock, correctly sees that session already exists and joins it instead of creating a duplicate. Scans of **different** tables never contend with each other, since each locks a different row. This is stated here explicitly, per the brief's §31 instruction not to rely on application-level checks alone — the lock, not a prior `SELECT` check, is what actually prevents the race.

---

## 12. Table Status Integration

Per the audited (§3), actual Phase 2 `TableStatus` enum: **`active`, `inactive` — two values only.** The brief's illustrative `AVAILABLE/OCCUPIED/RESERVED/MAINTENANCE/INACTIVE` list does not exist in this project and is not introduced now.

**Which permits session creation:** only `active` tables, whose branch and restaurant are also active — the exact same chain Phase 2's `QrResolutionController` already checks for its "not currently available" response. Phase 4 reuses this check unchanged (§5.2); an `inactive` table never reaches `HandleQrScanAction`'s session-creation logic at all.

**No new status is added, and this is a deliberate, explained "no," not an oversight:** whether a table currently has a live customer sitting at it is **fully and correctly derivable** by querying `customer_sessions` for an active, non-expired row against that `dining_table_id` — it does not need to be redundantly re-stored as a third value on `dining_tables.status`. Storing it there as well would create a two-source-of-truth synchronization problem (every session create/expire/close would need to remember to also flip the table's own status, and any missed edge case leaves the two permanently inconsistent) for a fact that's already one simple, cheap, indexed query away. `DiningTable::activeCustomerSession(): ?CustomerSession` (a small `hasOne` relationship scoped to `status = active AND expires_at > now`) is the correct, single-source-of-truth way to answer "is someone currently here," used by the staff session-view screen (§20.4).

---

## 13. Database Design

### 13.1 `customer_sessions` — **CREATE**

| Column | Type | Nullable | Default | Index/Unique | FK | Deletion behavior | Purpose |
|---|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | — | PK | — | — | |
| restaurant_id | BIGINT UNSIGNED | no | — | INDEX | to restaurants.id | RESTRICT | Denormalized for direct restaurant-scoped queries, matching the established Phase 2/3 convention |
| branch_id | BIGINT UNSIGNED | no | — | INDEX | to branches.id | RESTRICT | Same reasoning |
| dining_table_id | BIGINT UNSIGNED | no | — | INDEX(dining_table_id, status) | to dining_tables.id | RESTRICT | The permanent, immutable link to the physical table — see §6.2 for why this, and never `qr_token`, is what a session references |
| status | VARCHAR(20) | no | `active` | INDEX(status, expires_at) | — | — | `CustomerSessionStatus` enum cast; see §10 |
| expires_at | TIMESTAMP | no | — | (composite above) | — | — | Absolute TTL from creation, §10.5/§25 — **not** extended by activity |
| last_activity_at | TIMESTAMP | yes | null | — | — | — | Observability only for the staff view (§20.4) — explicitly **not** used in any expiration calculation (§10.5) |
| closed_at | TIMESTAMP | yes | null | — | — | — | Set only on manual closure, distinguishing it from natural expiry |
| closed_by_user_id | BIGINT UNSIGNED | yes | null | — | to users.id | SET NULL | Staff actor who closed it, null = system/future-automated closure (§10.5) |
| timestamps | | | | | | | |

**Explicitly rejected fields, with reasoning:**
- `started_at` — redundant with `created_at`; adding a column that is always identical to an existing one is pure duplication.
- `metadata` (JSON) — no current field needs deferring into a speculative catch-all; if a genuine need arises later, it's an additive column then, with a real, named purpose, not a JSON grab-bag now.
- A per-row session token/hash — deliberately **not** here; see `customer_session_tokens` below and §11.4 for why.

### 13.2 `customer_session_tokens` — **CREATE**

| Column | Type | Nullable | Default | Index/Unique | FK | Deletion behavior | Purpose |
|---|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | — | PK | — | — | |
| customer_session_id | BIGINT UNSIGNED | no | — | INDEX | to customer_sessions.id | CASCADE | A token has no independent meaning without its session — same reasoning Phase 3 applied to `menu_item_branch`'s FKs |
| token_hash | VARCHAR(64) | no | — | **UNIQUE** | — | — | SHA-256 hex digest (§9.4) — the actual lookup key for every authenticated customer request |
| created_at | TIMESTAMP | no | — | — | — | — | When this specific device joined. **No `updated_at`** — a token row is immutable once created; there is nothing about it that is ever modified in place, so including a column that would never change is unnecessary, a deliberate, explained deviation from this project's usual "always include full timestamps" default |

### 13.3 `users` — **DO NOT TOUCH**

No column, index, or constraint on `users` changes in Phase 4. `closed_by_user_id` above references it but requires no modification to the referenced table itself.

### 13.4 `dining_tables`, `branches`, `restaurants` — **DO NOT TOUCH**

Referenced by FK only. `TableStatus` is not modified (§12). No column is added to any of these tables.

### 13.5 Every other Phase 1–3 table — **DO NOT TOUCH**

Including `menu_categories`, `menu_items`, `menu_item_branch`, `roles`, `permissions`, and their pivots.

---

## 14. Models and Relationships

### 14.1 `CustomerSession`

- Namespace: `App\Domains\QRSession\Models\CustomerSession`
- Table: `customer_sessions`
- Casts: `status` to `CustomerSessionStatus` (backed enum cast), `expires_at`/`closed_at`/`last_activity_at` to `datetime`
- Relationships: `belongsTo(Restaurant::class)`, `belongsTo(Branch::class)`, `belongsTo(DiningTable::class)`, `belongsTo(User::class, 'closed_by_user_id')`, `hasMany(CustomerSessionToken::class)`
- Route key: not applicable — no route ever binds a `CustomerSession` directly from a URL segment; staff routes reach it via the table (§18.2), never a raw session ID in a URL, deliberately minimizing exposed internal IDs
- Hidden: nothing — the sensitive value (`token_hash`) lives entirely on the child model
- Fillable: **`[]`, deliberately empty.** No Form Request or admin form ever mass-assigns a field on this model — every write happens through a named Action (`ResolveOrCreateCustomerSessionAction`, `CloseCustomerSessionAction`) via explicit property assignment. An empty allow-list is a stronger, more precise statement of intent than a populated one for a model with no legitimate mass-assignment path at all.
- Domain methods: `isActive(): bool` (status check + lazy `expires_at` check combined, so callers never have to remember to check both separately)
- Serialization: never serialized to any customer-facing JSON/view directly; the staff view reads specific fields explicitly, not a raw model dump

### 14.2 `CustomerSessionToken`

- Namespace: `App\Domains\QRSession\Models\CustomerSessionToken`
- Table: `customer_session_tokens`
- Casts: none beyond the inherited `created_at`
- Relationships: `belongsTo(CustomerSession::class)`
- Fillable: `[]`, same reasoning as above — always written via `ResolveOrCreateCustomerSessionAction`
- Hidden: `['token_hash']` — defense in depth; this model should essentially never be serialized anywhere, but marking the hash hidden costs nothing and guards against an accidental future mistake

### 14.3 `DiningTable` — one additive method, no schema change

`activeCustomerSession(): HasOne`, scoped to `status = 'active' AND expires_at > now()` (§12). This is a **model addition**, not a Phase 2 file modification in the sense of changing existing behavior — it's a new relationship method on an existing model, added because the new domain needs it, following the same "additive, not destructive" spirit as every other documented touch in this plan. If Phase 2's actual `DiningTable` model is easily extendable, this is added directly to it (one new method, nothing removed or changed); if the audit reveals a reason this is awkward, a query scope in the QRSession domain achieves the same thing without touching the Phase 2 file at all — the Developer Agent decides based on what it actually finds, per §47 of the brief.

---

## 15. Actions / Services

No repository is created for this domain — the same conclusion reached fresh for Restaurant/Branch/Table (Phase 2) and Menu (Phase 3), for the same reason: every query here (find an active session for a table with a lock, find a session by token hash, list active sessions for a branch) is a simple, single-model Eloquent query or a two-table join expressible as a local scope, with no multi-filter reusable complexity and no reason a persistence implementation would ever be swapped. This is the third domain in a row landing on "no" here, each independently evaluated rather than copied forward by default.

### 15.1 `HandleQrScanAction`

- Namespace: `Domains\QRSession\Actions\HandleQrScanAction`
- Dependencies: `Domains\Restaurant\Actions\ResolveTableByQrTokenAction` (injected, cross-domain — Phase 2's existing, unmodified Action), `ResolveOrCreateCustomerSessionAction` (§15.2)
- Public method: `execute(string $qrToken): QrScanResultDTO`
- Responsibility: the single orchestration entry point called from `QrResolutionController`'s modified branch (§5.2). Resolves the table via the reused Phase 2 Action; if not found or the table/branch/restaurant chain isn't active, returns a `not_found`/`unavailable` result exactly mirroring Phase 2's existing behavior; only if the table is genuinely usable does it call `ResolveOrCreateCustomerSessionAction` and return a `session_ready` result carrying the session and its new raw token.
- Return values, not exceptions: every outcome here — including "invalid token" — is a **normal, expected** result of hitting a public endpoint (mistyped URLs, stale prints, bots), modeled as data via the DTO's status field, not as a thrown exception. This is a deliberate contrast with §15.3 below, where a failure genuinely is exceptional relative to what that code path expects.
- Why it exists: keeps `QrResolutionController` thin — it calls this one method and renders based on the returned status, with no branching logic of its own beyond that.

### 15.2 `ResolveOrCreateCustomerSessionAction`

- Namespace: `Domains\QRSession\Actions\ResolveOrCreateCustomerSessionAction`
- Dependencies: none beyond Eloquent
- Public method: `execute(DiningTable $table): array{session: CustomerSession, rawToken: string}`
- Responsibility: implements §11.5's policy and §11.6's locking exactly. Assumes the caller has already confirmed the table is usable (§15.1) — this Action's own contract is deliberately narrower ("given a valid table, resolve-or-create a session"), keeping the "is this table even usable" question, which is a different responsibility, out of it.
- Error behavior: none in normal operation — this method always succeeds once called with a valid table, by construction of the policy in §11.5.
- Transport-agnostic: never touches cookies, `Request`, or `Response` — the calling controller (via `HandleQrScanAction`'s returned DTO) is responsible for setting the cookie from the returned raw token. This keeps the Action layer's established "no HTTP knowledge" rule intact even at this genuinely HTTP-adjacent boundary.
- Why it exists: the one place implementing both the multi-device join-or-create policy and the concurrency-safe row lock — real, non-trivial, security-relevant logic that deserves its own tested, single-responsibility class.

### 15.3 `ValidateCustomerSessionAction`

- Namespace: `Domains\QRSession\Actions\ValidateCustomerSessionAction`
- Public method: `execute(string $rawToken): CustomerSession` (throws on failure)
- Responsibility: hashes the incoming raw token, looks it up in `customer_session_tokens`, loads the joined `CustomerSession`, and checks it is genuinely usable right now — `status === Active` **and** `expires_at` still in the future (the lazy-expiration check, §10.5), opportunistically flipping a stale-but-still-`Active`-in-the-database row to `Expired` as a side effect of discovering it. Throws `InvalidCustomerSessionException` if no token matches at all, `CustomerSessionClosedException` if the session's status is `Closed`, `CustomerSessionExpiredException` if expired (whether by stored status or by the lazy check).
- Error behavior: **exceptions**, deliberately — unlike §15.1, this method is called by `EnsureCustomerSession` middleware (§17) on a request that already presumes a valid session exists; its absence at that point genuinely is the exceptional case relative to that request's own precondition.
- Why it exists: keeps the actual validation semantics out of the middleware entirely, per the brief's explicit §21 instruction, in one small, directly testable class.

### 15.4 `CloseCustomerSessionAction`

- Namespace: `Domains\QRSession\Actions\CloseCustomerSessionAction`
- Public method: `execute(CustomerSession $session, ?User $closedBy = null): void`
- Responsibility: guards `status === Active` — if already `Closed` or `Expired`, this is a **no-op**, not an error (§30 of the brief's explicit idempotency requirement — calling "close" on an already-closed session twice, e.g. from a slow double-click, must not fail). Otherwise sets `status = Closed`, `closed_at = now()`, `closed_by_user_id = $closedBy?->id`, and dispatches `CustomerSessionClosed` (§24).
- Why it exists: the single legitimate path to manual closure, used by the staff UI now (§20.4) and, per §10.5, by Phase 8's future payment-completion flow without modification.

### 15.5 `ExpireCustomerSessionsCommand` — not an Action, deliberately

A scheduled Artisan command (`app/Console/Commands/ExpireCustomerSessionsCommand.php` — top-level, matching Phase 1's own precedent for `rms:create-super-admin` rather than the brief's illustrative domain-nested `Console/` folder), containing a single bulk query-builder `update()` statement (`UPDATE customer_sessions SET status = 'expired' WHERE status = 'active' AND expires_at <= NOW()`). This is deliberately **not** wrapped in an Action: it isn't a use case triggered by a controller or user request, it's a periodic housekeeping sweep — a different category of operation, matching how the Master Plan's own `GenerateDailySalesSummaryJob` lives directly in the scheduling layer rather than behind an Action. Full detail in §25.

---

## 16. DTOs / Enums / Exceptions

### 16.1 DTOs

`QrScanResultDTO` — the one genuinely multi-field, cross-boundary DTO in this domain: a status field (`not_found` | `unavailable` | `session_ready`) plus the relevant nullable payload for each case (table/branch for `unavailable`, session + raw token for `session_ready`). This is what `HandleQrScanAction` returns to the controller.

No separate "session creation result" DTO is introduced — `ResolveOrCreateCustomerSessionAction`'s return value is internal plumbing consumed only by `HandleQrScanAction` within the same domain, never crossing a Controller boundary directly. Forcing a third named DTO class purely for this internal hand-off would be ceremony, consistent with this project's repeated "not every internal return value needs its own class" stance.

### 16.2 Enums

`CustomerSessionStatus` (backed string enum): `Active`, `Expired`, `Closed` — the only one needed (§10.1).

### 16.3 Exceptions

| Exception | Distinct from the others because... |
|---|---|
| `CustomerSessionExpiredException` | The customer-facing "session expired, please rescan" page is a genuinely different message from "closed" — the brief's own §28 UI list treats them as separate pages, so the distinction earns its own type |
| `CustomerSessionClosedException` | Same reasoning, different message ("this table's session has ended") |
| `InvalidCustomerSessionException` | Covers both "no token presented" and "token doesn't match anything" — these two situations are **not** split into separate exceptions, because the middleware's response to both is identical from the customer's perspective ("please rescan the QR code") — no behavioral difference, so no justification for two classes |

`TableUnavailableForCustomerSessionException`, listed as a candidate in the brief, is **not created** — Phase 2's `QrResolutionController` already handles "table/branch not usable" via plain conditional branching, not an exception, and Phase 4 reuses that existing behavior (§5.2) rather than retrofitting it into a new exception-based style purely for Phase 4's own stylistic preference.

---

## 17. Middleware

### 17.1 `EnsureCustomerSession`

- Namespace: `Domains\QRSession\Http\Middleware\EnsureCustomerSession`
- Responsibilities, deliberately thin (per the brief's explicit §21 instruction that business rules stay out of middleware):
  1. Read the raw token from the dedicated cookie (§17.2).
  2. Call `ValidateCustomerSessionAction::execute()` (§15.3) — all actual validation logic lives there, not here.
  3. On success: resolve `CustomerSessionContext` (§17.3) for this request, update `last_activity_at` (throttled — see below), continue.
  4. On failure (any of the three exceptions from §16.3): render the corresponding customer-facing page directly (§23) — no redirect to a different route, the same URL simply renders different content based on outcome, mirroring exactly how Phase 2's `/t/{qrToken}` already handles its own not-found/unavailable branches.
- Applied to: the new `/customer/menu` route (§18.1) and, by design, every future Phase 5+ customer-facing route (cart, order) — this middleware is the stable seam those phases attach to without modification.
- `last_activity_at` write throttling: only updated if the stored value is more than a few minutes stale, to avoid a write on literally every single request — a minor, deliberate efficiency choice, not a correctness requirement (§13.1 already established this field is observability-only).

### 17.2 Cookie design

- Name: `rms_customer_session` — **not** Laravel's own session cookie name, keeping this mechanism fully decoupled from Laravel's session subsystem (§9.2's Option 1 rejection).
- Flags: `HttpOnly`, `Secure` (env-driven — true in production, matching Phase 1's existing `SESSION_SECURE_COOKIE` pattern), `SameSite=Lax`.
- Value: the raw token only — nothing else encoded in it.
- Lifetime: set to match `expires_at` at issuance, but this is a **convenience/cleanup signal only** — the DB row remains the actual authority; a manipulated or stale cookie is caught by `ValidateCustomerSessionAction`'s DB-backed check regardless of what the cookie itself claims.

### 17.3 `CustomerSessionContext`

- Namespace: `Domains\QRSession\Services\CustomerSessionContext`
- A **Service**, not a DTO — the distinction matters: a DTO is immutable data constructed fresh per call; this needs to be the one shared instance for the current request. Bound via Laravel's container `scoped()` lifetime (one instance per request, resolved by the container — the correct, standard mechanism for this), explicitly **not** a static/global, per the brief's own §20 warning.
- Exposes: `session(): CustomerSession`, `table(): DiningTable`, `branch(): Branch`, `restaurant(): Restaurant`.
- Populated once, by the middleware, after successful validation.
- Why it matters beyond Phase 4: this is the exact, named seam Phase 5's order-placement logic attaches to — "give me the current customer session's table/branch/restaurant" without re-deriving it from a cookie or request object itself.

---

## 18. Routing

### 18.1 New file: `routes/domains/qr-session.php`

Following the existing per-domain route-file convention (Phase 1's `auth.php`, Phase 2's `restaurant.php`/`qr.php`, Phase 3's `menu.php`).

| Route | Method | Middleware | Name |
|---|---|---|---|
| `/customer/menu` | GET | `EnsureCustomerSession` | `customer.menu` |
| `/admin/tables/{table}/session` | GET | `permission:view-tables` | `tables.session.show` |
| `/admin/tables/{table}/session/close` | POST | `permission:manage-tables` | `tables.session.close` |

**`/customer/menu` carries no dedicated rate limiter beyond the app's default web-group throttling** — the same conclusion Phase 3 reached for its own public `/menu/{branch}` route, and if anything this route is *less* exposed (it requires a valid session credential to reach at all, whereas Phase 3's route is fully open). Applying a bespoke limiter here anyway would be reflexive, not risk-driven.

**No `password.confirm` on session closure** — a deliberate contrast with Phase 1's role-assignment and Phase 2's QR-regeneration precedents. Closing a customer session is a routine, low-blast-radius, effectively-reversible (the customer just rescans) operational action a manager might perform many times per shift — it does not belong in the same sensitivity class as those two, and applying that extra friction here would be pattern-matching rather than a real risk assessment.

### 18.2 `GET /t/{qrToken}` — unchanged

Route, name (`qr.resolve`), path, and `throttle:qr-resolve` limiter are all exactly as Phase 2 defined them. Nothing in `routes/domains/qr.php` changes (§5.3).

### 18.3 `GET /menu/{branch}` (Phase 3) — unchanged, coexists

Remains as Phase 3 built it: a direct, unauthenticated, non-session-gated preview/testing route. It is not deprecated or redirected — it continues to serve the purpose Phase 3 already documented for it (direct testing, sharing a menu link, a fallback if a customer's session expires mid-browse).

### 18.4 Staff routes are table-scoped, never expose a raw session ID in a URL

`/admin/tables/{table}/session` resolves the table's *current* active session via `DiningTable::activeCustomerSession()` (§14.3) — no `customer_sessions.id` ever appears in a URL, minimizing exposed internal identifiers where a cleaner alternative (scoping by the already-authorized table) exists.

---

## 19. Customer Menu Integration

`GET /customer/menu` calls a new, small `Domains\QRSession\Http\Controllers\CustomerMenuController@show`, which:

1. Reads the branch from `CustomerSessionContext::branch()` (§17.3) — no branch ID in the URL or request at all.
2. Calls `PublicMenuQueryService::forBranch($branch, app()->getLocale())` — **Phase 3's exact, unmodified service method** (§5.1).
3. Renders **`resources/views/menu/public.blade.php` unchanged** — the identical Blade file, passed the identical variable shape Phase 3's own `/menu/{branch}` route already passes it.

No new menu-rendering markup is written. No cart, add-to-order button, or any ordering affordance is added to this view or introduced anywhere in Phase 4 — the brief's explicit boundary. Branch filtering, active-category/item filtering, effective price/availability resolution (including branch overrides), and localization are all Phase 3's existing, unmodified logic — Phase 4 contributes only the session-gated *route* to reach it, exactly the reuse boundary Phase 3's own plan named in advance: *"the reuse boundary is the service method, not this specific route."*

---

## 20. Security

| Concern | Treatment |
|---|---|
| Unpredictable tokens | QR token: Phase 2, unchanged (§7). Session token: `Str::random(64)`, §9.5 |
| Token enumeration | Session token lookup is by hash, indexed, high-entropy — same infeasibility argument as Phase 2's QR token, stronger given the longer length |
| Session fixation | Every session-establishing event (join or create) issues a **fresh** token/cookie (§11.4) — a device never reuses a token it didn't just receive from the server |
| Session hijacking | Mitigated by `HttpOnly` (no JS access to the cookie), `Secure` in production, and the token never appearing in a URL after the initial landing redirect (§9.2) |
| URL token exposure / browser history / Referer leakage | Structurally avoided by Option 3's design (§9.2) — the raw token exists in exactly one place: the cookie. It is never a query parameter, path segment, or embedded link anywhere in Phase 4 |
| Cookie security | `HttpOnly`, `Secure` (env-driven), `SameSite=Lax`, distinct cookie name from Laravel's own session (§17.2) |
| CSRF | Laravel's default `VerifyCsrfToken` remains globally enabled, unchanged. Session **creation** happens via a `GET` request (visiting a printed QR code) — this is standard, correct practice for "exchange a link into a session" flows (comparable to email-verification links) and is not a CSRF vulnerability: an attacker tricking a victim into visiting a QR link gains nothing exploitable, since only the victim's own browser receives the resulting session cookie. Phase 4 introduces **no** state-changing customer-facing forms (menu browsing is read-only); Phase 5's future cart/order forms will need standard `@csrf` protection exactly like every other form in this project, which requires no new mechanism when that time comes. |
| Cross-table access | Structurally prevented, not just checked: a token's hash resolves to exactly one `customer_sessions` row, which has exactly one `dining_table_id`, fixed at creation — there is no code path by which a token issued at Table 5 can resolve to Table 7's context |
| Cross-branch access | Same structural guarantee, one level up the chain (`branch_id` denormalized alongside `dining_table_id`, §13.1) |
| Authorization boundaries (staff) | `view-tables`/`manage-tables` (existing Phase 1/2 permissions, §20.3), enforced via `permission:` middleware plus `CustomerSessionPolicy`'s scope check (§20.4), mirroring `TablePolicy`'s exact two-tier restaurant/branch shape from Phase 2 |
| Safe logging | Never a raw token or its hash in a routine log line (§22 elaborates); `CustomerSessionClosed`'s log listener records only `customer_sessions.id`, `dining_table_id`, `branch_id`, event name, and timestamp |
| Input validation | The only customer-facing input in this phase is the `qrToken` path parameter (already validated by Phase 2's existing lookup) and the session cookie (validated entirely server-side against the DB, never trusted at face value) |

### 20.1 Rate limiting — see §21

### 20.2 What's explicitly reused, not re-decided

Everything in §7 (QR token security). This section covers only what's genuinely new to Phase 4.

### 20.3 No new permissions

`view-tables` and `manage-tables` (Phase 1's existing catalog, already enforced by Phase 2 for tables generally) are reused exactly as-is for viewing/closing a table's session. This is the third domain in a row (after Phase 3) to conclude "zero new permissions needed," each time freshly evaluated: closing a session is judged *less* sensitive than the two precedents that did earn a split permission (Phase 1's `assign-roles`, Phase 2's `regenerate-table-qr`) — it's a routine, reversible-in-effect, high-frequency operational action, not a privilege-escalation or physical-asset-invalidation risk.

### 20.4 `CustomerSessionPolicy`

| Method | Rule |
|---|---|
| `view(User $actor, CustomerSession $session)` | `$actor->can('view-tables')` + the same two-tier restaurant/branch scope check as `TablePolicy` (Phase 2) — copied directly, since the scoping *shape* is identical: a session belongs to a table, which belongs to a branch, which belongs to a restaurant |
| `close(User $actor, CustomerSession $session)` | `$actor->can('manage-tables')` + same scope |

The staff "view session" screen shows: status, started (`created_at`), expires at, last activity (§13.1's observability field), and the number of connected devices (`$session->tokens()->count()`, §11.4) — small, genuinely useful, cheap to compute.

---

## 21. Rate Limiting

| Endpoint | Limiter | Reasoning |
|---|---|---|
| `GET /t/{qrToken}` | `throttle:qr-resolve` (Phase 2, unchanged) | Already covers the entry point this phase's session creation happens through — no separate, additional limiter layered on top |
| `GET /customer/menu` | None beyond default web-group throttling | Requires a valid session credential to reach at all — a narrower exposure than Phase 3's already-unrated `/menu/{branch}`, so the same "no special limiter needed" conclusion applies, reapplied deliberately rather than by default |
| `POST /admin/tables/{table}/session/close` | None beyond the standard authenticated-app baseline | Consistent with every other Phase 1/2/3 staff mutation route except the two that explicitly earned extra protection (login, and the two `password.confirm`-gated actions) — this one doesn't meet that bar (§18.1) |
| `ExpireCustomerSessionsCommand` | N/A — not an HTTP endpoint | Runs via the scheduler, not reachable by a client at all |

No new rate limiter definitions are introduced beyond confirming `qr-resolve` (Phase 2) still applies to the one route it always applied to.

---

## 22. Localization

Reuses Phase 0/1/2/3's existing bilingual mechanism and `rms.locales` config (Phase 3) without modification. The new pieces needing translation strings: the three customer-facing outcome states not already covered by Phase 2 (session expired, session closed, invalid/no session — Phase 2's own not-found/unavailable messages are already translated and untouched), plus the small staff session-view screen's labels.

**Customer locale detection:** identical mechanism to Phase 3's public menu (session/cookie or `?lang=` query param, whichever Phase 0 actually established) — not a new, session-specific locale mechanism. The customer's locale choice is **not** persisted onto the `customer_sessions` row (no `locale` column was added in §13 — evaluated and rejected: the existing app-wide locale-resolution mechanism already handles this per-request without needing session-level storage, and anonymous customers have no durable identity for a stored preference to meaningfully attach to across visits anyway).

RTL/LTR: verified (not redesigned) against the small set of new customer-facing pages (§23) and the staff session-view screen.

---

## 23. Customer UI

Only what Phase 4 actually needs — no redesign of Phase 3's menu.

```
resources/views/customer/
|-- invalid-qr.blade.php          (rendered by QrResolutionController -- reuses Phase 2's existing
|                                   not-found response; a Phase 4 view only if Phase 2's own
|                                   placeholder needs visual polish, otherwise Phase 2's existing
|                                   view is reused verbatim)
|-- table-unavailable.blade.php    (same reuse note -- Phase 2's existing "not currently available"
|                                    view, not rebuilt)
|-- session-expired.blade.php      (new -- rendered by EnsureCustomerSession on CustomerSessionExpiredException)
+-- session-closed.blade.php       (new -- rendered on CustomerSessionClosedException)

resources/views/admin/tables/
+-- session.blade.php               (new -- the staff "view/close active session" screen, Section 20.4)
```

`resources/views/menu/public.blade.php` (Phase 3) is rendered as-is for the success case — no new customer-facing "menu entry" view is created, since Phase 3's view already is that view (§19).

All new views: Bootstrap 5, no Livewire/Vue/React/Inertia/Tailwind/Alpine.js, minimal Vanilla JS (a confirmation dialog on the staff "close session" button — nothing customer-facing needs JavaScript at all in this phase, since browsing is entirely server-rendered and there's no client-side interaction beyond following links).

Nav: one additive link from the existing table edit screen (`resources/views/admin/tables/edit.blade.php`, Phase 2, one-line addition — "View Active Session") to the new staff session-view screen, mirroring exactly the same one-line-nav-addition pattern Phase 2 used on Phase 1's layout and Phase 3 used on the main app nav.

---

## 24. Events

### 24.1 Rejected, with reasoning

| Candidate | Verdict |
|---|---|
| `CustomerSessionCreated` | **Rejected.** No current consumer — the staff "view active sessions" screen is a live query against `customer_sessions`, not something that needs an event-sourced update, and session creation is ordinary customer traffic, not a security-relevant action in the way Phase 1's staff-lifecycle events were |
| `CustomerSessionExpired` | **Rejected.** Expiry happens via a bulk `UPDATE` (§15.5), not a per-row Action invocation — dispatching an event per expired row would require switching the cleanup command from an efficient bulk update to a per-row loop specifically to support a listener nothing currently needs, a real cost with no current benefit |

### 24.2 Accepted, with a concrete, named reason (not "for consistency")

`CustomerSessionClosed` — dispatched by `CloseCustomerSessionAction` (§15.4) regardless of actor. Two concrete justifications, not a pattern-matching default:

1. **Audit value for staff-triggered closure**, mirroring Phase 1's `UserStatusChanged` reasoning exactly — a staff member ending someone else's active access is worth a log trail.
2. **The named, concrete integration point §10.5/§42 of this brief explicitly asks for**: Phase 8 (Payment) will trigger session closure on payment completion; having this event already fired, with a nullable actor field already supporting a null/system value, means Phase 8 attaches a listener rather than inventing its own closure-notification mechanism.

Listener: `LogQrSessionActivity` — writes one structured log line (session ID, table ID, branch ID, actor ID or null, event name, timestamp — never a token or its hash) to the standard log channel only, matching the identical Phase 11 audit-log boundary Phase 1 and Phase 2 already established (no `audit_logs` table write yet — that's still Phase 11 scope).

---

## 25. Cleanup / Expiration

**Lazy expiration is the primary mechanism** (§10.5, §15.3): every real request through `EnsureCustomerSession` checks `expires_at` directly, regardless of the stored `status` — so customer-facing correctness never depends on a background job having run recently.

**The scheduled command exists for housekeeping, not correctness:** `php artisan rms:expire-customer-sessions` (via `ExpireCustomerSessionsCommand`, §15.5), registered in `routes/console.php`, running **every 5 minutes** — matching the Master Plan's original cadence for this exact concept. A single bulk `UPDATE ... SET status = 'expired' WHERE status = 'active' AND expires_at <= NOW()`. Idempotent by construction (re-running it when nothing is newly stale is a no-op `UPDATE` matching zero rows). Failure handling: if the query fails, Laravel's scheduler logs the failure through its standard mechanism — no bespoke retry/alerting is introduced, consistent with keeping this a "simplest reliable solution" per the brief's own instruction.

**No queue, no Redis, no `ShouldQueue`** — this runs synchronously as a scheduled command, exactly like every prior phase's periodic tasks.

**Retention:** expired/closed rows are **not** deleted or pruned in Phase 4 — they remain in `customer_sessions` indefinitely. This is a deliberate, minimal choice: the table is low-volume, deletion adds a real risk (a future Phase 5 `orders.customer_session_id` FK would need these rows to still exist for historical order integrity), and no requirement in this phase asks for pruning. If retention/archival ever becomes a real need, that's a future, separate decision — flagged in §32.

---

## 26. Testing Strategy

Pest, following Phase 1–3's conventions exactly.

### 26.1 QR (mostly regression confirmation, not new coverage)

- Existing Phase 2 QR tests still pass unmodified — a required pre-condition (§3), not new Phase 4 work.
- New: the modified branch of `QrResolutionController` — a valid, active table now results in a session being created/joined and a redirect to `/customer/menu`, while the not-found and unavailable branches remain byte-for-byte the same as Phase 2's own tests already assert.

### 26.2 Table

- Invalid/inactive table rejected before any session logic runs (reusing Phase 2's existing checks — confirmed, not re-implemented).
- Cross-branch access: a token issued at Branch A's table cannot be presented to reach Branch B's `/customer/menu` content (structurally impossible per §20, tested directly).

### 26.3 Sessions

- Valid scan creates a session with the correct `restaurant_id`/`branch_id`/`dining_table_id`.
- The raw token is never observable in the response body/redirect URL — only in the `Set-Cookie` header.
- `expires_at` is set correctly from `config('rms.qr_session.ttl_minutes')`.
- A second scan of the same active table's QR does **not** create a second `customer_sessions` row, but does create a second `customer_session_tokens` row (§11.4) — the core multi-device assertion.
- Valid session accepted by `EnsureCustomerSession`; invalid/expired/closed sessions each rejected with the correct, distinct page (§16.3/§23).
- A session past `expires_at` but still `status=active` in the DB (pre-cleanup) is correctly rejected by the lazy check, and is opportunistically flipped to `Expired` as a side effect.

### 26.4 Concurrency

- The core race test: two simulated simultaneous requests scanning the same table's QR result in exactly one `customer_sessions` row and two `customer_session_tokens` rows — directly exercising the `lockForUpdate()` mechanism (§11.6), not merely asserting the end state without proving the lock is what produced it (e.g., by asserting behavior under an artificially delayed/interleaved test setup where a naive check-then-create implementation would visibly fail).

### 26.5 Authorization

- A role without `view-tables` gets 403 on the staff session-view screen; a role without `manage-tables` gets 403 on close, while still being able to view.
- Cross-restaurant/cross-branch staff access blocked, mirroring `TablePolicy`'s existing test shape from Phase 2.

### 26.6 Customer UI

- Valid QR to menu (asserting Phase 3's exact view is rendered with the correct branch's data).
- Each invalid/expired/closed/unavailable state renders its correct, distinct page.
- Arabic/English rendering correctness on the new pages.

### 26.7 Security

- No raw token or its hash appears in any log output generated during a full scan-to-menu flow (asserted directly against captured log output, not just claimed).
- Cookie flags (`HttpOnly`, `SameSite`, `Secure` in a production-like test config) are present on the `Set-Cookie` response header.
- CSRF: confirmed that the existing global CSRF middleware is untouched and still active on every other route in the app (a regression check, not new Phase 4 behavior to test in isolation, since Phase 4 introduces no new mutating customer-facing forms).

### 26.8 Coverage goals

`ResolveOrCreateCustomerSessionAction` (including the concurrency test), `ValidateCustomerSessionAction`, `CloseCustomerSessionAction`, `CustomerSessionPolicy`: 100% of branching logic — the same bar this project has consistently held for its security-critical surfaces. Overall Phase 4 code: >= 85%.

---

## 27. Static Analysis / Code Quality

Unchanged standard, verified rather than re-established:

```bash
./vendor/bin/pint
./vendor/bin/phpstan analyse   # only if configured in Phase 0
./vendor/bin/pest
npm run build
```

PSR-12, explicit return types, constructor injection, small focused classes — no new tooling introduced.

---

## 28. Ordered Implementation Tasks

**Rollback philosophy (unchanged from Phase 2/3):** every Phase 4 migration is purely additive (two new tables only — no existing table is altered). Each `down()` drops only what it added. The one modified file (`QrResolutionController`) is modified additively (its existing branches are untouched); reverting it to its Phase 2 state is a simple, isolated file revert with no schema implication.

**P4-T01 -- Audit Phases 0-3 & Git safety check**
- *Purpose:* Establish real ground truth (§3), specifically confirming Phase 2's QR layer matches this plan's §5-§8 exactly before anything is built on top of it.
- *Files affected:* none.
- *Dependencies:* none.
- *Implementation details:* run every check in §3's table; `git status`/`git branch`/`git log -n 5`.
- *Validation:* audit findings documented against §3/§4/§5.
- *Expected result:* confirmed ground truth, including explicit confirmation that `TableStatus` really is the two-value enum this plan assumes.
- *Rollback:* N/A -- read-only.

**P4-T02 -- Verify QR package state**
- *Purpose:* §8 -- confirm, not reinstall.
- *Files affected:* none, unless genuinely absent.
- *Dependencies:* P4-T01.
- *Implementation details:* `composer show simplesoftwareio/simple-qrcode`.
- *Validation:* package present at a Laravel-12-compatible version.
- *Expected result:* confirmed reuse, zero new installation in the normal case.
- *Rollback:* N/A.

**P4-T03 -- Inspect `DiningTable` model/status/lifecycle**
- *Purpose:* §12.
- *Files affected:* none.
- *Dependencies:* P4-T01.
- *Implementation details:* confirm `TableStatus` values, confirm `QrResolutionController`'s exact current branching.
- *Validation:* documented match against §12/§5.2.
- *Expected result:* Phase 4's Policy/routing decisions are built on verified fact, not assumption.
- *Rollback:* N/A.

**P4-T04 -- Inspect Restaurant/Branch relationships**
- *Purpose:* confirms the denormalization convention (§13.1) to follow.
- *Files affected:* none.
- *Dependencies:* P4-T01.
- *Implementation details:* confirm `restaurant_id`/`branch_id` presence and FK shape on `dining_tables`.
- *Validation:* documented.
- *Expected result:* consistent schema conventions carried forward.
- *Rollback:* N/A.

**P4-T05 -- Inspect Menu customer-facing implementation**
- *Purpose:* §19 -- confirms the exact reuse contract.
- *Files affected:* none.
- *Dependencies:* P4-T01.
- *Implementation details:* confirm `PublicMenuQueryService::forBranch()`'s real signature and `menu/public.blade.php`'s real variable expectations.
- *Validation:* documented.
- *Expected result:* zero-touch reuse (§19) is achievable as planned, or any real mismatch is flagged (§32) before Phase 4 writes a controller against a wrong assumption.
- *Rollback:* N/A.

**P4-T06 -- Document deviations found in T01-T05**
- *Purpose:* no silent redesign.
- *Files affected:* a short deviation note.
- *Dependencies:* P4-T01-T05.
- *Implementation details:* for each divergence, record expected/found/compatible-or-not/proposed change awaiting approval.
- *Validation:* every divergence has a written disposition.
- *Expected result:* zero silent architecture changes.
- *Rollback:* N/A.

**P4-T07 -- Add `rms.qr_session` config block**
- *Purpose:* §13/§25's TTL and cleanup cadence.
- *Files affected:* `config/rms.php` (additive keys only -- existing `qr.*` keys from Phase 2 untouched).
- *Dependencies:* P4-T01.
- *Implementation details:* `qr_session.ttl_minutes = 180`, `qr_session.cleanup_interval_minutes = 5` (informational -- the actual schedule is defined in `routes/console.php`, this key documents the intended cadence).
- *Validation:* `config('rms.qr_session.ttl_minutes')` resolves correctly.
- *Expected result:* configuration available to every subsequent task.
- *Rollback:* revert the additive keys; nothing else depends on them yet.

**P4-T08 -- Create `customer_sessions` migration**
- *Purpose:* §13.1.
- *Files affected:* one migration.
- *Dependencies:* P4-T04.
- *Implementation details:* columns exactly per §13.1; three `RESTRICT` FKs, one `SET NULL` FK; composite indexes as specified.
- *Validation:* `php artisan migrate` succeeds; schema matches §13.1 exactly; FK constraints verified via attempted invalid inserts.
- *Expected result:* table ready.
- *Rollback:* `php artisan migrate:rollback --step=1` -- safe, nothing yet depends on this table.

**P4-T09 -- Create `customer_session_tokens` migration**
- *Purpose:* §13.2.
- *Files affected:* one migration.
- *Dependencies:* P4-T08.
- *Implementation details:* columns per §13.2; `CASCADE` FK; `UNIQUE(token_hash)`.
- *Validation:* duplicate hash insert rejected at the DB level; cascade behavior verified.
- *Expected result:* table ready.
- *Rollback:* roll back this migration only.

**P4-T10 -- Create `CustomerSessionStatus` enum**
- *Purpose:* §16.2.
- *Files affected:* `Domains/QRSession/Enums/CustomerSessionStatus.php`.
- *Dependencies:* none beyond project scaffolding.
- *Implementation details:* backed string enum, exactly three cases.
- *Validation:* unit test confirms casting to/from the `status` column.
- *Expected result:* typed status ready.
- *Rollback:* delete the file; nothing depends on it until T11.

**P4-T11 -- Create Eloquent models**
- *Purpose:* §14.
- *Files affected:* `CustomerSession.php`, `CustomerSessionToken.php`; one additive method on the existing `DiningTable.php` (§14.3).
- *Dependencies:* P4-T08-T10.
- *Implementation details:* exactly per §14, including the empty `$fillable` arrays and the `isActive()` domain method.
- *Validation:* relationships traverse correctly in tinker; mass-assignment blocked as expected.
- *Expected result:* models ready.
- *Rollback:* independent files; the `DiningTable` addition can be reverted without touching Phase 2's migration.

**P4-T12 -- Build `QrScanResultDTO`**
- *Purpose:* §16.1.
- *Files affected:* one DTO file.
- *Dependencies:* P4-T11.
- *Implementation details:* status enum + case-appropriate nullable payload fields.
- *Validation:* unit round-trip test.
- *Expected result:* typed contract ready for `HandleQrScanAction`.
- *Rollback:* independent file.

**P4-T13 -- Build the three exceptions**
- *Purpose:* §16.3.
- *Files affected:* three exception classes.
- *Dependencies:* none beyond scaffolding.
- *Implementation details:* exactly the three listed, with the explicit non-split of "invalid" reasoning honored (no fourth class).
- *Validation:* thrown/caught correctly in the Action tests that reference them.
- *Expected result:* exception surface complete.
- *Rollback:* independent files.

**P4-T14 -- Build `ResolveOrCreateCustomerSessionAction`**
- *Purpose:* §15.2, §11.4-§11.6.
- *Files affected:* one Action file.
- *Dependencies:* P4-T07, P4-T11.
- *Implementation details:* `DB::transaction()` + `lockForUpdate()` on the `DiningTable` row; join-or-create per §11.5's table; generates+hashes a new token unconditionally, returns the raw value.
- *Validation:* the concurrency test (§26.4) and the multi-device join test (§26.3) are written against this task's output.
- *Expected result:* the core, security-critical logic of this phase, correctly race-safe.
- *Rollback:* independent file, no schema impact.

**P4-T15 -- Build `ValidateCustomerSessionAction`**
- *Purpose:* §15.3.
- *Files affected:* one Action file.
- *Dependencies:* P4-T13, P4-T11.
- *Implementation details:* hash, lookup `customer_session_tokens`, load session, status/expiry check, lazy-expire side effect, throw the correct exception.
- *Validation:* the session-validation feature tests (§26.3).
- *Expected result:* correct, single-source validation logic ready for the middleware.
- *Rollback:* independent file.

**P4-T16 -- Build `CloseCustomerSessionAction`**
- *Purpose:* §15.4.
- *Files affected:* one Action file.
- *Dependencies:* P4-T11.
- *Implementation details:* idempotent guard, field updates, dispatches `CustomerSessionClosed`.
- *Validation:* double-close-is-a-no-op test explicitly asserted.
- *Expected result:* the single legitimate closure path, ready for both staff use now and Phase 8 later.
- *Rollback:* independent file.

**P4-T17 -- Build `HandleQrScanAction`**
- *Purpose:* §15.1.
- *Files affected:* one Action file.
- *Dependencies:* P4-T12, P4-T14, and Phase 2's existing `ResolveTableByQrTokenAction` (reused, not modified).
- *Implementation details:* orchestrates exactly per §15.1; returns `QrScanResultDTO`, never throws.
- *Validation:* the QR-flow feature tests (§26.1/§26.3), including confirming the not-found/unavailable branches still match Phase 2's existing behavior exactly.
- *Expected result:* the single entry point the modified controller branch calls.
- *Rollback:* independent file.

**P4-T18 -- Build `CustomerSessionContext`**
- *Purpose:* §17.3.
- *Files affected:* one Service file; a `scoped()` binding in `Domains/QRSession/Providers/QRSessionServiceProvider.php`.
- *Dependencies:* P4-T11.
- *Implementation details:* exactly the four accessor methods; container-scoped lifetime, not static.
- *Validation:* resolving it twice within the same simulated request returns the same instance; resolving it in a second, separate request returns a fresh one.
- *Expected result:* the seam Phase 5 attaches to.
- *Rollback:* independent files.

**P4-T19 -- Build `EnsureCustomerSession` middleware**
- *Purpose:* §17.1.
- *Files affected:* one middleware file; alias registration in `bootstrap/app.php` (additive).
- *Dependencies:* P4-T13, P4-T15, P4-T18.
- *Implementation details:* exactly the five responsibilities in §17.1; the three failure branches each render their own view (§23) rather than a generic error.
- *Validation:* the middleware-level feature tests (§26.3/§26.6).
- *Expected result:* the reusable gate every customer-facing route (this phase's and Phase 5's) will sit behind.
- *Rollback:* independent file; the `bootstrap/app.php` alias line can be reverted independently.

**P4-T20 -- Build `QRSessionServiceProvider`; register in the domain aggregator**
- *Purpose:* §22 (domain structure).
- *Files affected:* one Provider file; one additive registration line in `DomainServiceProvider`.
- *Dependencies:* P4-T18.
- *Implementation details:* registers `CustomerSessionContext`'s scoped binding and `CustomerSessionPolicy`.
- *Validation:* `Gate::forUser($manager)->allows('close', $session)` resolves correctly.
- *Expected result:* the domain's container wiring complete.
- *Rollback:* revert the registration line and delete the provider independently.

**P4-T21 -- Build `CustomerSessionPolicy`**
- *Purpose:* §20.4.
- *Files affected:* one Policy file.
- *Dependencies:* P4-T11.
- *Implementation details:* two methods, copying `TablePolicy`'s exact two-tier scope shape.
- *Validation:* the authorization dataset tests (§26.5).
- *Expected result:* authorization surface complete, zero new permissions (§20.3).
- *Rollback:* independent file.

**P4-T22 -- Modify `QrResolutionController`**
- *Purpose:* §5.2 -- the one deliberate Phase 2 touch.
- *Files affected:* `Domains/Restaurant/Http/Controllers/QrResolutionController.php` (Phase 2 file, additively modified -- only its `session_ready`-equivalent branch changes).
- *Dependencies:* P4-T17.
- *Implementation details:* the previously-static-placeholder branch now calls `HandleQrScanAction`, sets the session cookie from the returned raw token, and redirects to `route('customer.menu')`. Every other line in the file is untouched.
- *Validation:* Phase 2's own existing tests for the not-found/unavailable branches still pass unmodified (§3's baseline confirmation, re-verified here); a new test confirms the modified branch's new behavior.
- *Expected result:* the QR-to-session bridge is live, on the exact same public URL restaurants already have printed.
- *Rollback:* revert this one file to its Phase 2 state; no schema or route-file change is entangled with it, so this is a clean, isolated revert if ever needed.

**P4-T23 -- Build `CustomerMenuController`**
- *Purpose:* §19.
- *Files affected:* one Controller file.
- *Dependencies:* P4-T18, and Phase 3's existing `PublicMenuQueryService` (reused, not modified).
- *Implementation details:* reads context, calls the Phase 3 service, renders Phase 3's exact view.
- *Validation:* the customer-menu-integration feature tests (§26.6).
- *Expected result:* a valid session reaches the real, unmodified menu.
- *Rollback:* independent file.

**P4-T24 -- Build `StaffCustomerSessionController`**
- *Purpose:* §20.4.
- *Files affected:* one Controller file.
- *Dependencies:* P4-T16, P4-T21.
- *Implementation details:* `show`/`close`, each Policy-gated, each delegating to exactly one Action.
- *Validation:* the staff-facing feature tests (§26.5).
- *Expected result:* staff can view/close a table's active session.
- *Rollback:* independent file.

**P4-T25 -- Configure routes**
- *Purpose:* §18.
- *Files affected:* new `routes/domains/qr-session.php`; one additive `require` line in `routes/web.php`.
- *Dependencies:* P4-T19, P4-T22, P4-T23, P4-T24.
- *Implementation details:* exactly the three routes in §18.1; confirms `routes/domains/qr.php` needs zero edits (§18.2).
- *Validation:* `php artisan route:list --path=customer` and `--path=admin/tables` match §18 exactly; `php artisan route:list --name=qr.resolve` shows it completely unchanged from Phase 2.
- *Expected result:* complete, correctly guarded route surface.
- *Rollback:* the new route file can be emptied/reverted without touching any other layer; the one additive `require` line in `web.php` can be removed independently.

**P4-T26 -- Build customer-facing error/status Blade views**
- *Purpose:* §23.
- *Files affected:* `session-expired.blade.php`, `session-closed.blade.php` (new); confirm Phase 2's existing not-found/unavailable views are reused as-is, or apply minimal visual polish to them only if genuinely needed.
- *Dependencies:* P4-T19.
- *Implementation details:* Bootstrap 5, localized, no ordering affordances.
- *Validation:* manual check of all four outcome states, both locales.
- *Expected result:* every non-success outcome has a correct, distinct customer-facing page.
- *Rollback:* independent files.

**P4-T27 -- Build the staff session-view Blade screen**
- *Purpose:* §23, §20.4.
- *Files affected:* `resources/views/admin/tables/session.blade.php` (new); one additive link in `resources/views/admin/tables/edit.blade.php` (Phase 2 file, one line).
- *Dependencies:* P4-T24, P4-T25.
- *Implementation details:* status, timestamps, connected-device count, a close button with a confirmation dialog.
- *Validation:* manual smoke test as `admin`, `manager`, and a role without `view-tables` (should 403).
- *Expected result:* functional staff session management.
- *Rollback:* independent new file; the one-line edit to Phase 2's file can be reverted independently.

**P4-T28 -- Vanilla JS: close-session confirmation dialog**
- *Purpose:* §23.
- *Files affected:* a small addition to the existing JS entry point convention (Phase 2/3's pattern).
- *Dependencies:* P4-T27.
- *Implementation details:* native `confirm()` or the existing small-modal convention already established -- no new pattern introduced.
- *Validation:* manual interaction test; the underlying route still functions correctly with JS disabled (plain form POST).
- *Expected result:* consistent staff UX without a framework dependency.
- *Rollback:* independent, minimal addition.

**P4-T29 -- Localization pass**
- *Purpose:* §22.
- *Files affected:* `lang/en/*`, `lang/ar/*` (additive keys).
- *Dependencies:* P4-T26, P4-T27.
- *Implementation details:* translate every string introduced by this phase.
- *Validation:* manual check of both locales, including RTL, on every new screen.
- *Expected result:* fully bilingual Phase 4 UI.
- *Rollback:* additive keys only.

**P4-T30 -- Build `ExpireCustomerSessionsCommand`; register the schedule**
- *Purpose:* §25.
- *Files affected:* `app/Console/Commands/ExpireCustomerSessionsCommand.php`; one additive line in `routes/console.php`.
- *Dependencies:* P4-T08.
- *Implementation details:* the single bulk `UPDATE`, scheduled every 5 minutes.
- *Validation:* running the command against a seeded stale-active row correctly flips it; running it with nothing stale is a safe no-op.
- *Expected result:* housekeeping in place, correctness already guaranteed independently by lazy expiration.
- *Rollback:* the command and its one schedule line can each be reverted independently; no data-destructive path exists in it (it only ever sets `status='expired'`, never deletes).

**P4-T31 -- Build `CustomerSessionClosed` event + `LogQrSessionActivity` listener**
- *Purpose:* §24.2.
- *Files affected:* one Event, one Listener.
- *Dependencies:* P4-T16.
- *Implementation details:* fires from `CloseCustomerSessionAction`; listener logs only the safe fields listed in §24.2, never a token or hash.
- *Validation:* the log-content security test (§26.7).
- *Expected result:* Phase 8's documented integration point exists and is exercised by every Phase 4 closure already.
- *Rollback:* independent files.

**P4-T32 -- Unit tests**
- *Purpose:* §26.1-§26.5's unit-level portions.
- *Files affected:* `tests/Unit/Domains/QRSession/*`.
- *Dependencies:* corresponding implementation tasks.
- *Implementation details:* as specified throughout §26.
- *Validation:* `./vendor/bin/pest --filter=Domains\\QRSession` (unit) green.
- *Expected result:* business-logic correctness locked in, including the concurrency test.
- *Rollback:* N/A.

**P4-T33 -- Feature tests**
- *Purpose:* §26's feature-level portions.
- *Files affected:* `tests/Feature/Domains/QRSession/*`.
- *Dependencies:* P4-T32 and all implementation tasks.
- *Implementation details:* as specified.
- *Validation:* full HTTP-level suite green, including the modified `QrResolutionController` branch tests.
- *Expected result:* end-to-end confidence in the QR-scan-to-menu flow.
- *Rollback:* N/A.

**P4-T34 -- Re-run the full Phase 1-4 suite (regression check)**
- *Purpose:* confirm Phase 4 didn't regress Phases 0-3, with particular attention to Phase 2's QR tests given the one modified file.
- *Dependencies:* P4-T33.
- *Implementation details:* `./vendor/bin/pest` (whole suite).
- *Validation:* zero failures anywhere.
- *Expected result:* confirmed no cross-phase breakage -- especially confirming `QrResolutionController`'s not-found/unavailable branches are provably unchanged.
- *Rollback:* if a Phase 2 test now fails, that is a Phase 4 regression to fix, not a pre-existing issue to ignore (T01 already confirmed the baseline was green).

**P4-T35 -- Quality gates**
- *Purpose:* §27.
- *Dependencies:* P4-T34.
- *Implementation details:* Pint, PHPStan (if configured), `npm run build`.
- *Validation:* all green.
- *Expected result:* merge-ready.
- *Rollback:* N/A.

**P4-T36 -- Final Definition-of-Done verification & documentation**
- *Purpose:* close the phase.
- *Dependencies:* P4-T35.
- *Files affected:* `README.md`/architecture notes updated with the new domain, the new config keys, and the explicit statement that Phase 2's QR layer and Phase 3's menu were reused, not rebuilt.
- *Implementation details:* walk §30's checklist line by line against the real system.
- *Validation:* every line checked.
- *Expected result:* Phase 4 formally complete; Phase 5 may begin.
- *Rollback:* N/A.

---

## 29. Verification Commands

| Command | Why / when | Success means | If it fails |
|---|---|---|---|
| `composer validate` | T01 | `composer.json` well-formed | Fix before touching dependencies |
| `composer show simplesoftwareio/simple-qrcode` | T02 | Confirms reuse, not reinstall | If missing, that's a Phase 2 gap -- document (§32), do not silently reinstall as if it were a Phase 4 task |
| `php artisan about` | T01, T36 | Env/DB/cache/queue drivers unchanged since Phase 3 | Investigate before proceeding |
| `php artisan config:clear` | after T07 | New `qr_session.*` keys visible, not masked by a stale cache | Check `config/rms.php` syntax |
| `php artisan migrate:status` | after T08-T09 | Both new Phase 4 migrations show `Ran`, nothing else changed | Roll back per that task's notes, fix, retry |
| `php artisan route:list --name=qr.resolve` | T25 | Identical to its Phase 2 definition -- name, path, middleware | If it differs at all, that's a Phase 4 regression to fix immediately, not a variant to accept |
| `php artisan route:list --path=customer` | T25 | Matches §18.1 | Check route file/group middleware |
| `php artisan route:list --path=admin/tables` | T25 | New session routes present alongside Phase 2's existing table routes, none removed | Check for an accidental Phase 2 route conflict/overwrite |
| `./vendor/bin/pest` | T32-T34, T35 | Every test, old and new, green | Fix the specific failure; never skip |
| `./vendor/bin/pint --test` | T35 | No style violations | Auto-fix, re-verify |
| `./vendor/bin/phpstan analyse` | T35, only if configured from Phase 0 | No new errors | Address findings or document a false positive |
| `npm run build` | T35 | Vite build succeeds | Check for accidental non-Bootstrap/non-Vanilla-JS creep |

Never run `composer create-project`, `laravel new`, `git reset --hard`, `git clean -fd`, or any destructive command as part of this phase's verification.

---

## 30. Definition of Done

- [ ] Permanent QR identity exists -- confirmed as Phase 2's, reused unchanged, not rebuilt.
- [ ] QR securely resolves the correct table -- Phase 2's existing, unmodified `ResolveTableByQrTokenAction`.
- [ ] QR does not expose internal security-sensitive identifiers -- confirmed unchanged from Phase 2 (opaque 48-char token, never the DB ID).
- [ ] Customer sessions are anonymous and temporary -- no `users` row, no password, `expires_at` enforced on every request.
- [ ] Session lifecycle is explicit -- exactly three states, documented transitions, no reactivation path.
- [ ] Expired sessions cannot access the menu -- enforced by lazy expiration in `ValidateCustomerSessionAction`, tested directly.
- [ ] Closed sessions cannot access the menu -- same enforcement point, tested directly.
- [ ] Cross-table access is prevented -- structurally, via the token-session-table chain, not just checked.
- [ ] Cross-branch access is prevented -- same structural guarantee, one level up.
- [ ] Multiple-device policy is implemented consistently -- Option B, one shared session, multiple independently-hashed tokens via `customer_session_tokens`, concurrency-safe via row locking.
- [ ] Customer can reach the existing menu through a valid session -- Phase 3's exact `PublicMenuQueryService`/view, zero duplication.
- [ ] Staff QR/session operations respect RBAC -- `view-tables`/`manage-tables`, zero new permissions, `CustomerSessionPolicy` mirroring `TablePolicy`'s scoping exactly.
- [ ] Rate limiting exists where required -- `throttle:qr-resolve` (Phase 2, unchanged) covers the one entry point that needs it; deliberate, reasoned absence of additional limiters elsewhere.
- [ ] Security behavior is tested -- token hashing/comparison, cookie flags, no-raw-token-in-logs, CSRF regression.
- [ ] Concurrency behavior is tested -- the row-lock race test, not just an end-state assertion.
- [ ] Pest tests pass -- full Phase 1-4 suite, not just Phase 4's own.
- [ ] Static analysis passes where configured.
- [ ] Formatting checks pass.
- [ ] Frontend build passes.
- [ ] No Phase 5 functionality has been implemented -- no cart, order, order item, kitchen, waiter, cashier, or payment code anywhere in the diff.
- [ ] Existing Phases 0-3 remain intact -- confirmed by re-running their own tests, and by `QrResolutionController`'s untouched branches specifically re-verified, not assumed.

---

## 31. Expected Final Project Tree

```
app/
|-- Console/
|   `-- Commands/
|       |-- CreateSuperAdminCommand.php                      [KEEP -- Phase 1, untouched]
|       `-- ExpireCustomerSessionsCommand.php                  [CREATE]
`-- Domains/
    |-- Auth/                                                    [DO NOT TOUCH]
    |-- Restaurant/
    |   |-- Http/Controllers/
    |   |   `-- QrResolutionController.php                          [MODIFY -- one branch only]
    |   `-- (every other file)                                        [DO NOT TOUCH]
    |-- Menu/                                                            [DO NOT TOUCH]
    `-- QRSession/
        |-- Actions/
        |   |-- HandleQrScanAction.php                                      [CREATE]
        |   |-- ResolveOrCreateCustomerSessionAction.php                      [CREATE]
        |   |-- ValidateCustomerSessionAction.php                              [CREATE]
        |   `-- CloseCustomerSessionAction.php                                  [CREATE]
        |-- DTOs/
        |   `-- QrScanResultDTO.php                                              [CREATE]
        |-- Enums/
        |   `-- CustomerSessionStatus.php                                         [CREATE]
        |-- Events/
        |   `-- CustomerSessionClosed.php                                          [CREATE]
        |-- Exceptions/
        |   |-- CustomerSessionExpiredException.php                                 [CREATE]
        |   |-- CustomerSessionClosedException.php                                   [CREATE]
        |   `-- InvalidCustomerSessionException.php                                   [CREATE]
        |-- Listeners/
        |   `-- LogQrSessionActivity.php                                                [CREATE]
        |-- Http/
        |   |-- Controllers/
        |   |   |-- CustomerMenuController.php                                            [CREATE]
        |   |   `-- StaffCustomerSessionController.php                                      [CREATE]
        |   `-- Middleware/
        |       `-- EnsureCustomerSession.php                                                [CREATE]
        |-- Models/
        |   |-- CustomerSession.php                                                            [CREATE]
        |   `-- CustomerSessionToken.php                                                        [CREATE]
        |-- Policies/
        |   `-- CustomerSessionPolicy.php                                                        [CREATE]
        |-- Providers/
        |   `-- QRSessionServiceProvider.php                                                      [CREATE]
        `-- Services/
            `-- CustomerSessionContext.php                                                          [CREATE]

app/Domains/Restaurant/Models/DiningTable.php                                                        [MODIFY -- one additive method]
app/Providers/DomainServiceProvider.php                                                                [MODIFY -- one additive registration line]

config/
`-- rms.php                                                                                              [MODIFY -- additive qr_session.* keys only]

database/migrations/
|-- xxxx_create_customer_sessions_table.php                                                                [CREATE]
`-- xxxx_create_customer_session_tokens_table.php                                                            [CREATE]

resources/
|-- lang/{en,ar}/                                                                                              [MODIFY -- additive keys]
`-- views/
    |-- menu/public.blade.php                                                                                   [DO NOT TOUCH -- Phase 3, rendered as-is]
    |-- customer/
    |   |-- session-expired.blade.php                                                                             [CREATE]
    |   `-- session-closed.blade.php                                                                               [CREATE]
    `-- admin/tables/
        |-- edit.blade.php                                                                                          [MODIFY -- one additive link]
        `-- session.blade.php                                                                                        [CREATE]

routes/
|-- web.php                                                                                                          [MODIFY -- one additive require line]
`-- domains/
    |-- qr.php                                                                                                        [DO NOT TOUCH -- Phase 2]
    |-- restaurant.php                                                                                                 [DO NOT TOUCH -- Phase 2]
    |-- menu.php                                                                                                        [DO NOT TOUCH -- Phase 3]
    `-- qr-session.php                                                                                                   [CREATE]

routes/console.php                                                                                                        [MODIFY -- one additive schedule line]

tests/
|-- Unit/Domains/QRSession/*                                                                                                [CREATE]
`-- Feature/Domains/QRSession/*                                                                                              [CREATE]

Untouched, explicitly, in full:
Domains/Orders/, Domains/Kitchen/, Domains/Payment/, Domains/Reporting/ -- remain empty/absent.
Every Phase 1 (Domains/Auth), Phase 2 (Domains/Restaurant except the one noted file),
and Phase 3 (Domains/Menu, in full) file not explicitly listed above as MODIFY/CREATE.
```

---

## 32. Risks / Possible Conflicts

| Risk | Impact | Likelihood | Mitigation |
|---|---|---|---|
| The actual Phase 2 implementation doesn't match this plan's assumptions about `QrResolutionController`'s exact structure once really audited | High (blocks the one required Phase 2 touch) | Medium, since no real audit has occurred yet this session | P4-T01-T06 surface this immediately; if the controller's branching isn't cleanly extractable, the fallback (a small in-place refactor, §5.2) is already documented |
| Session hijacking via a stolen cookie | Medium | Low | `HttpOnly`/`Secure`/`SameSite=Lax`, short-lived relative to a typical visit, and closing/expiring a session immediately invalidates every token pointing at it |
| URL credential leakage | Structurally prevented by design (§9.2) rather than mitigated after the fact | N/A | The raw token is never placed in a URL anywhere in this plan |
| QR enumeration | Already Phase 2's concern, unchanged; `throttle:qr-resolve` plus high token entropy | Low | No new exposure introduced |
| Race conditions / duplicate active sessions | Medium if unmitigated | Low, but a real possibility under simultaneous scans | `lockForUpdate()` transaction (§11.6), directly tested (§26.4) |
| Table-status conflicts (a future need for real-time occupancy re-emerges) | Low | Low | The derived-query approach (§12) doesn't block adding a cached/denormalized indicator later if performance ever demands it -- that would be an additive optimization, not a redesign |
| Branch isolation bugs | High if present | Low | Structural (FK chain), not just checked -- tested explicitly (§26.2/§26.5) |
| Package compatibility (`simplesoftwareio/simple-qrcode`) | N/A -- not touched in Phase 4 | N/A | Already resolved by Phase 2; T02 only confirms |
| Conflicts with existing Phase 2 architecture | Low, by design -- only one file is touched, and additively | Low | §5's explicit, narrow scope of touches |
| Conflicts with existing Phase 3 menu integration | Low, by design -- zero touches | Low | §19's zero-modification reuse |
| Migration risk | Low | Low | Both new migrations are purely additive; no existing table is altered |
| Browser/session behavior (cookie not sent, e.g. blocked third-party cookies in an embedded context) | Low for this use case (first-party, direct navigation, not embedded) | Low | Not deeply mitigated beyond noting it's a first-party cookie in a direct-navigation flow, the lowest-risk cookie context that exists |
| Expiration/cleanup issues (stale rows accumulating faster than the sweep clears them) | Low at V1 scale | Low | Lazy expiration guarantees correctness regardless of sweep timing; the 5-minute cadence matches the Master Plan's original, already-considered default |

---

## 33. Decisions Requiring Approval

Everything **not** listed here is a standard implementation detail the Developer Agent may proceed with directly.

1. **Multiple-device policy: Option B, one shared table session (§11.1).** Alternative: Option A (one session per device), pushing bill-consolidation complexity onto Phase 5/8; or Option C (participant sub-identities), building split-billing infrastructure now with no current consumer.
2. **`customer_session_tokens` as a second table rather than storing one token directly on `customer_sessions` (§11.4).** Alternative: abandon hashing and store the session token plaintext (like the QR token) specifically to make "reissue the same raw token to a new device" trivial -- rejected here as the wrong trade (this token is a genuine bearer secret, unlike the QR token), but a legitimate simpler-schema alternative if the product owner is willing to accept that security trade-off.
3. **Absolute TTL only, no idle/activity-based extension (§10.5, §13.1).** Alternative: implement rolling/idle-timeout extension, adding a per-request write and more complex expiration logic, in case a generous absolute TTL (180 minutes) proves insufficient for genuinely long dining visits in practice.
4. **No `password.confirm` on staff session closure (§18.1).** Alternative: apply it anyway, matching the two existing sensitive-action precedents, even though this action was judged less severe than either.
5. **`CustomerSessionClosed` is the only new event; `CustomerSessionCreated`/`CustomerSessionExpired` are not fired (§24).** Alternative: fire all three now for symmetry/completeness, accepting listeners with no current purpose, in case Phase 9 (Reporting) later wants session-creation volume as a metric sooner than a "just add it then" approach would deliver it.
6. **No retention/pruning policy for expired/closed sessions (§25).** Alternative: add a scheduled archival or deletion policy now, even with no current storage-pressure evidence, as a precaution.
7. **Route naming: `/customer/menu`, distinct from Phase 3's `/menu/{branch}` and Phase 2's `/t/{qrToken}` (§18.1).** This is a naming choice with no functional alternative really at stake, but is flagged since the exact customer-facing URL shape is sometimes a product/branding concern worth a deliberate sign-off rather than an architect's default.

---

**Confirmed not implemented anywhere in this plan or its resulting diff** (mirroring the discipline established in Phase 3's own boundary section): Orders, Cart, Order Items, Kitchen, Waiter, Cashier, Payment, Payment Gateways, Reporting, Customer Accounts/Registration/Passwords, Loyalty/CRM, Inventory, WebSockets/Reverb, Push Notifications, Full Security Hardening, Multi-Tenancy. Phase 5 attaches to exactly two documented seams this phase leaves clean: `CustomerSessionContext` (§17.3, for reading the current table/branch/restaurant) and `CustomerSession` itself as the future `orders.customer_session_id` FK target (§10.5/§41 of the brief) -- nothing more is implemented, guessed at, or stubbed out in advance of that phase's own plan.
