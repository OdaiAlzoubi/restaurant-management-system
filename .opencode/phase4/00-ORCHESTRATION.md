# Phase 4 Orchestration — QR Customer Session

Source plan: `.opencode/RMS_Phase4_QR_Customer_Session_Implementation_Plan.md`
**Direction (approved): adapt in place** — evolve existing `Domains/QrSession`; keep
`/qr/{qr_token}` (`qr.scan`), `QrSession` model, occupied-flip. Deviations documented
in `02-DEVIATIONS.md`, never silent.

## Agent rules (binding for every agent)

1. READ ONLY: this file, `03-CONTRACTS.md`, your own task brief, predecessor
   handoff(s) listed here. Do NOT read the source plan doc; do NOT re-explore the
   repo beyond your scope.
2. Before exiting: write `.opencode/phase4/handoffs/A{n}-<slug>.md` using the
   handoff template below, and update the Task Board status column for your rows
   (mark `[x]` done or note blocked).
3. Run your gate commands yourself; paste result counts into your handoff.
4. Out-of-scope discovery → append to `02-DEVIATIONS.md`; do not fix outside scope.
5. Never touch files marked DO-NOT-TOUCH; never run destructive git/composer/artisan
   commands (`migrate:fresh` only where a brief explicitly allows it).
6. Code style: PSR-12 via Pint; explicit return types; constructor injection;
   NO code comments unless matching surrounding convention.

## Handoff template (~60 lines max)

```
# A{n} <Name> — Handoff
Status: DONE | BLOCKED (<reason>)
Files created: <paths>
Files modified: <paths>
Tests: <command> → <passed/failed counts>
Deviations added: <refs or none>
Contracts added/changed: <see 03-CONTRACTS.md sections>
Notes for successor: <gotchas, ordering constraints>
```

## Agent pipeline & gates

| # | Agent | Scope (source tasks) | Gate before next |
|---|---|---|---|
| A0 | Auditor | baseline suite green, 01-AUDIT.md, 02-DEVIATIONS.md | full suite pass count reported |
| A1 | Foundation | config block, 2 migrations (+backfills), QrSessionToken model + relations, DTO, exceptions | migrate ok + full suite still green |
| A2 | Core Actions | ResolveOrCreateSessionAction (row-lock join-or-create), ValidateRework (typed exceptions + lazy-expire flip), CloseQrSessionAction (idempotent + event dispatch point), HandleQrScanAction, QrSessionContext scoped service — NEW files wired additively; no HTTP behavior change yet | targeted unit checks pass; full suite green |
| A3 | HTTP Surface | EnsureValidQrSession rework (render distinct pages inline), QrSessionPolicy, StaffQrSessionController, CustomerMenuController, routes, retire superseded internals (incl. drop qr_sessions.session_token in cleanup migration), update QrScanController to new flow | route:list matches spec; full suite green (existing tests may be adjusted ONLY where behavior intentionally changed, noted in handoff) |
| A4 | UI & i18n | session-closed view, admin tables/session view, edit.blade link, JS confirm, lang en/ar | build passes; manual render notes |
| A5 | Ops & Events | QrSessionClosed event + LogQrSessionActivity listener, ExpireStaleQrSessionsJob alignment with new columns | closure logs exactly one safe line; suite green |
| A6 | Tests | unit + feature suites incl. concurrency race test, multi-device join, security assertions (token not in body/URL/log, cookie flags), permission matrix | pest QRSession filter green; full suite green |
| A7 | QA & Finalize | pint --test, npm run build, phpstan (if configured), DoD checklist, README/docs/schema/routes updates | all gates green |

## Task Board

- [x] A0 Auditor — baseline + audit + deviations ledger (gate BLOCKED: suite red on dirty tree — see handoffs/A0-auditor.md)
- [x] A1 Foundation — satisfied by pre-existing WIP; verified by A0, reconciled by Orchestrator
- [x] A2 Core Actions — WIP present; `HandleQrScanAction` promoted to single entry point w/ cookie-reuse semantics
- [x] A3 HTTP Surface — WIP present; `QrScanController` delegates to it (404 on inactive branch/restaurant); `QrSessionService` retired
- [x] A4 UI & i18n — WIP present; copy assertions made HTML-entity-safe
- [x] A5 Ops & Events — verified: provider listens `QrSessionClosed`→`LogQrSessionActivity` (ids only); sweep job aligned
- [x] A6 Tests — race-proof added (`ResolveOrCreateSessionRaceTest`, cross-connection lock guard)
- [x] A7 QA & Finalize — pint ✓, vite build ✓, route:list ✓, README/schema/routes/deviations updated

Current pointer: **COMPLETE**

## Execution log

1. A0 discovered the working tree already contained ~90% of the A1–A6 scope as
   uncommitted WIP with 4 failing tests — pipeline recalibrated build → reconcile.
2. Orchestrator reconciliation: controller delegation + branch-active 404,
   service retirement, 2 entity-safe copy assertions, Symfony cookie-expiry
   assertion rewrite, `2026_08_22_100010.down()` hardened for NULL token rows.
3. Added `tests/Unit/Domains/QrSession/ResolveOrCreateSessionRaceTest.php`
   (guard connection holds `lockForUpdate`; resolver must block with 1205,
   create nothing, then succeed after release).
4. Final gates: full suite **555 passed / 1483 assertions**, pint clean,
   `npm run build` ok, route surface matches docs/routes.md.
5. Deviations D8–D15 recorded in `docs/deviations.md`.
