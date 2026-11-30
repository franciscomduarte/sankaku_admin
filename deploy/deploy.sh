#!/usr/bin/env bash
# Roda NA VPS, chamado pelo GitHub Actions a cada push na main.
# Uso: deploy.sh <sha-do-commit>
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/sankaku-admin}"
SHA="${1:-origin/main}"

cd "$APP_DIR"

echo "==> Atualizando código para $SHA"
git fetch --quiet origin main
git reset --hard "$SHA"

echo "==> Dependências PHP"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> Assets"
npm ci --no-audit --no-fund
npm run build

# modo manutenção só durante as migrations e o cache
php artisan down --retry=10 || true
trap 'php artisan up' EXIT

echo "==> Migrations"
php artisan migrate --force

echo "==> Caches"
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

echo "==> Recarregando PHP-FPM"
sudo -n /usr/bin/systemctl reload php8.4-fpm

echo "==> Deploy concluído: $(git rev-parse --short HEAD)"
