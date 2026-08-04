#!/usr/bin/env bash
# RMS — nightly backup wrapper (spatie/laravel-backup).
# Schedules are already wired in routes/console.php:
#   backup:run   @ 02:00 (DB dump + storage/app/public archive)
#   backup:clean @ 02:30 (30-day rolling retention)
# This script is for ad-hoc runs / maintenance only.

set -euo pipefail

APP_DIR="${1:-/var/www/rms}"
cd "${APP_DIR}"

echo "[rms-backup] running backup at $(date -Is)"
php artisan backup:run --disable-notifications

echo "[rms-backup] cleaning old backups"
php artisan backup:clean --disable-notifications

echo "[rms-backup] done. Latest backups:"
php artisan backup:list 2>/dev/null || true