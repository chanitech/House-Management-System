#!/usr/bin/env bash
# Deploy the latest git version on the server (cPanel / shared hosting).
# Usage: bash deploy.sh [branch]   — defaults to main
set -euo pipefail

BRANCH="${1:-main}"
cd "$(dirname "$0")"

echo "==> Putting the app into maintenance mode"
php artisan down || true

echo "==> Fetching and checking out origin/${BRANCH}"
git fetch origin "$BRANCH"
# --hard discards any code edits made directly on the server.
# .env, storage/ contents and vendor/ are untracked and are NOT touched.
git reset --hard "origin/${BRANCH}"

echo "==> Clearing stale bootstrap caches (fixes the Laravel Pail error)"
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/config.php bootstrap/cache/routes-*.php

echo "==> Installing production dependencies"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Running database migrations"
php artisan migrate --force

echo "==> Clearing application caches"
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo "==> Fixing storage permissions"
chmod -R u+rwX,g+rwX storage bootstrap/cache
mkdir -p storage/framework/cache/laravel-excel
chmod -R u+rwX,g+rwX storage/framework/cache

echo "==> Leaving maintenance mode"
php artisan up

echo "==> Deploy complete"
