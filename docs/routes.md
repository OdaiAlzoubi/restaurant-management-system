# RMS Route Conventions

Domain route files live in `routes/domains/*.php`, each `require`d from `routes/web.php`.
Route files wrap definitions in `Route::middleware('web')->group(...)`.

# Base paths per domain

| Domain | Base path | Phase |
|---|---|---|
| Auth | `/auth/*` (login/logout/password/2FA via Fortify), `/admin/*` for user management | 1 |
| Restaurant | `/admin/restaurant/*`, `/admin/branches/*`, `/admin/tables/*` | 2 |
| Menu | `/admin/menu/*`, `/customer/menu` (public, QR-session-gated) | 3 |
| QRSession | `/qr/{qr_token}` (scan endpoint, `throttle:qr-scan`), `/customer/menu` (session-gated, Phase 4), `/admin/tables/{table}/session*` | 4 |
| Orders | `/customer/menu/order`, `/customer/order/{order}` (tracking), `/waiter/*` | 5/7 |
| Kitchen | `/kitchen` (board view + polling JSON endpoint) | 6 |
| Payment | `/cashier/*` (payment), `/cashier/invoice/{order}` | 8 |
| Reporting | `/reports/*`, `/dashboard` (manager landing) | 9 |
| Root | `/` → welcome/"coming soon" view (replaced in Phase 1 by login redirect) | 0 |

# Middleware aliases to register

Register in `bootstrap/app.php` → `withMiddleware(...)` → `->alias([...])` (Laravel 13):

- `qr.session` → `App\Domains\QRSession\Http\Middleware\EnsureValidQrSession` (Phase 4)

# Named rate limiters to register

Register in `bootstrap/app.php` → `withRouting(...)` → `->throttleApi(...)` or via `RateLimiter::for(...)` in a service provider (Fortify's provider already registers `login`). Plan §10 limits:

| Limiter | Limit | Scope |
|---|---|---|
| `login` | 5/min | per IP+email pair (already registered by FortifyServiceProvider) |
| `qr-scan` | 30/min | per IP |
| `place-order` | 10/min | per QR session |
| `api-polling` | sensible cap | per client/IP to prevent board polling abuse |

Usage: `throttle:qr-scan`, `throttle:place-order` on the relevant routes.

# Admin routes — Restaurant domain (Phase 2R)

All under the authenticated `admin.` group (`{locale}/admin/...`), with inline
`permission:` middleware (Spatie). The retired `/admin/settings` surface
(`admin.settings.*`, permission `manage-settings`) is replaced by `/admin/restaurant`.

| Route name | Method | URI | Middleware / permission |
|---|---|---|---|
| `admin.restaurant.show` | GET | `/admin/restaurant` | `permission:view-restaurant` |
| `admin.restaurant.update` | PATCH | `/admin/restaurant` | `permission:manage-restaurant` |
| `admin.branches.activate` | POST | `/admin/branches/{branch}/activate` | `permission:manage-branches` |
| `admin.branches.deactivate` | POST | `/admin/branches/{branch}/deactivate` | `permission:manage-branches` |
| `admin.tables.edit` | GET | `/admin/tables/{table}/edit` | `permission:manage-tables` |
| `admin.tables.update` | PATCH | `/admin/tables/{table}` | `permission:manage-tables` |
| `admin.tables.activate` | POST | `/admin/tables/{table}/activate` | `permission:manage-tables` |
| `admin.tables.qr.preview` | GET | `/admin/tables/{table}/qr/preview` | `permission:view-tables` (SVG, `image/svg+xml`) |
| `admin.tables.qr.download` | GET | `/admin/tables/{table}/qr/download` | `permission:view-tables` (PNG attachment `table-{id}.png`) |
| `admin.tables.qr.regenerate` | POST | `/admin/tables/{table}/qr/regenerate` | `permission:regenerate-table-qr` + `password.confirm` (Fortify) |

Policy authorizations (in controllers): `restaurant.view`/`restaurant.update` →
`RestaurantPolicy`; branch flows → `BranchPolicy` (`updateStatus` for
activate/deactivate); table flows → `TablePolicy` (two-tier restaurant + branch
scope; ability `regenerate` for QR rotation). Removed in 2R: `admin.settings.*`,
`admin.tables.qr` (GET streaming), `admin.tables.regenerate-qr`.

# QR Session routes — customer + staff (Phase 4)

| Route name | Method | URI | Middleware / permission |
|---|---|---|---|
| `qr.scan` | GET | `/qr/{qr_token}` | `throttle:qr-scan`; resolves table (404 when unknown/inactive table or inactive branch/restaurant), joins-or-creates the table's shared session, sets the `rms_qr_session` cookie, redirects to `customer.menu` |
| `session.expired` | GET | `/session-expired` | legacy standalone page (middleware now renders inline instead) |
| `customer.menu` | GET | `/customer/menu` | `qr.session` (`EnsureValidQrSession`) — renders Phase 3's public menu for the session's branch; invalid/expired/closed sessions each render their own localized page |
| `admin.tables.session.show` | GET | `/admin/tables/{table}/session` | `permission:view-tables` + `QrSessionPolicy@view` two-tier scope |
| `admin.tables.session.close` | POST | `/admin/tables/{table}/session/close` | `permission:manage-tables` + `QrSessionPolicy@close` scope; idempotent, dispatches `QrSessionClosed` |

No raw session ID ever appears in a staff URL — staff reach the current session through the table.

# Laravel 13 notes

- Middleware aliases, rate limiters and route config are registered in `bootstrap/app.php` (NOT `app/Http/Kernel.php`).
- Providers registered in `bootstrap/providers.php`.
- `routes/web.php` requires `routes/domains/*.php` (already wired at Phase 0).
