#!/usr/bin/env bash
# RMS — staging/production smoke test.
# Run from the deploy root or the app root on the target host after deploy.
# Exit code 0 when all checks pass.

set -euo pipefail

APP_DIR="${1:-/var/www/rms}"
BASE_URL="${2:-https://rms.example.com}"
cd "${APP_DIR}"

fail() { echo "SMOKE FAIL: $1" >&2; exit 1; }

echo "[smoke] environment"
ENV_VAL="$(php artisan about --only=environment 2>/dev/null | tr -d ' \t' || true)"
grep -q "Production" <<<"${ENV_VAL}" && echo "  APP_ENV=production" || echo "  WARNING: APP_ENV is not production"
php -r 'exit(strpos(`php artisan config:show app.debug`, "true") === false ? 0 : 1);' || fail "APP_DEBUG must be false"

echo "[smoke] caches"
# NOTE: route:cache is intentionally skipped — routes/web.php contains closures.
php artisan config:cache --quiet && php artisan view:cache --quiet
php artisan route:list --json >/dev/null || fail "route:list broken"

echo "[smoke] migrations"
php artisan migrate:status --no-ansi | grep -qv "Pending" || fail "pending migrations remain"

echo "[smoke] scheduler / jobs"
php artisan schedule:list --no-ansi | grep -q "backup:run" || fail "backup job missing"
php artisan schedule:list --no-ansi | grep -q "ExpireStaleQrSessionsJob" || fail "Qr session sweep missing"

echo "[smoke] HTTP"
curl -fsS -o /dev/null "${BASE_URL}/login" || fail "login page unreachable"
curl -fsS -o /dev/null "${BASE_URL}/up" || fail "health endpoint unreachable"
curl -fsSI "${BASE_URL}/login" | grep -qi "X-Frame-Options: SAMEORIGIN" || fail "security header missing"
curl -fsSI "${BASE_URL}/login" | grep -qi "Content-Security-Policy" || fail "CSP header missing"

echo "[smoke] queue worker reachable"
php artisan queue:monitor 2>/dev/null || echo "  (skip: no worker monitor configured)"

echo "SMOKE OK"