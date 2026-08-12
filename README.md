<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# RMS — Restaurant Management System

Laravel 13.23 restaurant management system: QR-table ordering, kitchen/waiter/cashier
flows, RBAC (Spatie), translatable (en/ar) menu & names, audit logging.

## Phase-2R: dynamic QR, branch codes, restaurant settings

- **Dynamic QR (zero disk writes)** — table QR codes are rendered on demand via
  `QrCodeGeneratorService`: `previewSvg(DiningTable)` (SVG, `image/svg+xml`) and
  `downloadPng(DiningTable)` (streamed PNG attachment `table-{id}.png`). No PNGs are
  written to disk anymore (`qr_image_path` column deprecated but kept; existing files
  in `storage/app/public/qr` are legacy artifacts).
- **QR preview/download/regenerate** at `/admin/tables/{table}/qr/*`:
  `tables.qr.preview` + `tables.qr.download` require `view-tables`;
  `tables.qr.regenerate` requires the new **admin-only** permission
  `regenerate-table-qr` **and** `password.confirm` (Fortify). Regeneration rotates the
  `qr_token`; the old token is recorded in the audit log only as a SHA-256 hash
  (never plaintext).
- **Restaurant settings at `/admin/restaurant`** (`admin.restaurant.show` /
  `admin.restaurant.update`, permissions `view-restaurant` / `manage-restaurant`)
  — single settings screen that replaces the retired `/admin/settings`
  (`manage-settings` permission removed in this phase).
- **Branch `code`** — required, uppercase alphanumeric, unique per restaurant
  (`BRN-001` …); branches are soft-deleted and may carry a nullable `timezone`.
- **Timezone inheritance** — `Branch::effectiveTimezone()` resolves
  `branch.timezone ?? restaurant.timezone ?? 'UTC'`; `restaurants.timezone` added
  (default `UTC`).
- **Table status reasons** — `dining_tables.status_reason` (nullable, shown in the
  admin tables list); tables are soft-deleted. Branch/table activate/deactivate
  endpoints (`branches.activate/deactivate`, `tables.activate/deactivate`).
- **Config** — `rms.qr.public_route_prefix` (`qr`), `rms.qr.token_length` (`48`),
  `rms.qr.format` (`png`) in `config/rms.php`; the public scan URL stays
  `/qr/{qr_token}` (route `qr.scan`, throttle `qr-scan`).
- **Tests:** 491 passed, 0 failed (1250→1243 assertions after the `manage-settings`
  matrix row removal). Run `vendor/bin/pint --test` and `php artisan test`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
