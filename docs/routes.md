# RMS Route Conventions

Domain route files live in `routes/domains/*.php`, each `require`d from `routes/web.php`.
Route files wrap definitions in `Route::middleware('web')->group(...)`.

# Base paths per domain

| Domain | Base path | Phase |
|---|---|---|
| Auth | `/auth/*` (login/logout/password/2FA via Fortify), `/admin/*` for user management | 1 |
| Restaurant | `/admin/restaurant/*`, `/admin/branches/*`, `/admin/tables/*` | 2 |
| Menu | `/admin/menu/*`, `/customer/menu` (public, QR-session-gated) | 3 |
| QRSession | `/qr/{qr_token}` (scan endpoint, `throttle:qr-scan`) | 4 |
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

# Laravel 13 notes

- Middleware aliases, rate limiters and route config are registered in `bootstrap/app.php` (NOT `app/Http/Kernel.php`).
- Providers registered in `bootstrap/providers.php`.
- `routes/web.php` requires `routes/domains/*.php` (already wired at Phase 0).
