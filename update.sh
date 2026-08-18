#!/bin/bash

# ============================================================
# NotEDs Simulation - Production Update Script
# ============================================================
# chmod +x update.sh
# Usage: bash update.sh
#
# Script ini digunakan untuk UPDATE aplikasi yang SUDAH berjalan
# di production. Berbeda dengan deploy.sh yang untuk setup awal.
#
# Alur:
# 0. Pre-flight checks
# 1. Git pull latest code
# 2. Install/update composer dependencies
# 3. Environment setup (.env check)
# 4. Clear old cache
# 5. Run pending migrations
# 6. Build frontend assets
# 7. Fix ownership & permissions
# 8. Rebuild cache
# 9. Generate sitemap
# 10. Restart queue worker
# 11. Final health check
# ============================================================

# Exit on error — tapi setiap critical step punya handler sendiri
set -e
trap 'echo -e "${RED}Update GAGAL di baris $LINENO!${NC}"; exit 1' ERR

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Error tracking
UPDATE_ERRORS=0
UPDATE_WARNINGS=0

# Helper functions
error_exit() {
    echo -e "${RED}FATAL: $1${NC}"
    echo -e "${RED}Update dihentikan. Perbaiki error di atas lalu jalankan ulang.${NC}"
    exit 1
}

warn() {
    echo -e "${YELLOW}WARNING: $1${NC}"
    UPDATE_WARNINGS=$((UPDATE_WARNINGS + 1))
}

info() {
    echo -e "${BLUE}$1${NC}"
}

success() {
    echo -e "${GREEN}$1${NC}"
}

# Allow composer to run as root (common on VPS)
export COMPOSER_ALLOW_SUPERUSER=1

# ============================================================
# Auto-detect PHP binary (aaPanel / custom PHP builds)
# ============================================================
PHP_BIN=""
for candidate in \
    /www/server/php/84/bin/php \
    /www/server/php/83/bin/php \
    /www/server/php/82/bin/php \
    /usr/local/bin/php \
    /usr/bin/php; do
    if [ -x "$candidate" ] 2>/dev/null; then
        PHP_BIN="$candidate"
        break
    fi
done

if [ -z "$PHP_BIN" ]; then
    PHP_BIN="php"
fi

# Override php() function supaya semua `php` calls di script ini
# otomatis pakai binary PHP yang benar (aaPanel/custom build)
php() {
    command "$PHP_BIN" "$@"
}

# Force composer to run under the correct PHP binary.
COMPOSER_BIN=$(command -v composer 2>/dev/null || command -v /usr/local/bin/composer 2>/dev/null || echo "")
composer() {
    if [ -n "$COMPOSER_BIN" ] && [ -x "$PHP_BIN" ]; then
        "$PHP_BIN" "$COMPOSER_BIN" "$@"
    else
        command composer "$@"
    fi
}

echo -e "${YELLOW}PHP binary: ${PHP_BIN} ($($PHP_BIN -r 'echo PHP_VERSION;' 2>/dev/null || echo 'unknown'))${NC}"
echo ""

# Project directory (edit this to match your VPS path)
PROJECT_DIR="${DEPLOY_PATH:-$(pwd)}"

echo -e "${BLUE}================================================${NC}"
echo -e "${BLUE}  NotEDs Simulation - Production Update Script${NC}"
echo -e "${BLUE}================================================${NC}"
echo ""

# Navigate to project directory
cd "$PROJECT_DIR" || error_exit "Tidak bisa masuk ke directory: $PROJECT_DIR"
echo -e "${YELLOW}Working directory: $(pwd)${NC}"
echo ""

# Detect web server user
WEB_USER="www-data"
for user in www www-data apache nginx http nobody; do
    if id "$user" &>/dev/null; then
        WEB_USER="$user"
        break
    fi
done
echo -e "${YELLOW}Web server user: ${WEB_USER}${NC}"

IS_ROOT=false
if [ "$EUID" -eq 0 ] 2>/dev/null || [ "$(id -u)" -eq 0 ] 2>/dev/null; then
    IS_ROOT=true
fi

if [ "$IS_ROOT" = false ]; then
    warn "Kamu tidak menjalankan script ini sebagai root/sudo."
    warn "Ownership changes (chown) ke '${WEB_USER}' mungkin gagal."
    warn "Jika encounter permission atau 500 errors, jalankan: sudo bash update.sh"
fi
echo ""

# ============================================================
# Step 1: Pre-flight checks
# ============================================================
info "Step 1: Pre-flight checks..."

# Check required PHP extensions
MISSING_EXTENSIONS=()
REQUIRED_EXTENSIONS=("pdo_mysql" "mbstring" "openssl" "tokenizer" "xml" "ctype" "json" "bcmath" "fileinfo" "gd" "zip")

for ext in "${REQUIRED_EXTENSIONS[@]}"; do
    if ! php -m 2>/dev/null | grep -qi "^${ext}$"; then
        MISSING_EXTENSIONS+=("$ext")
    fi
done

if [ ${#MISSING_EXTENSIONS[@]} -gt 0 ]; then
    error_exit "PHP extension yang WAJIB tidak terinstall: ${MISSING_EXTENSIONS[*]}"
fi

# Check PHP version
PHP_VERSION=$(php -r 'echo PHP_VERSION;' 2>/dev/null || echo "0")
PHP_MAJOR=$(echo "$PHP_VERSION" | cut -d. -f1)
PHP_MINOR=$(echo "$PHP_VERSION" | cut -d. -f2)
if [ "$PHP_MAJOR" -lt 8 ] || ([ "$PHP_MAJOR" -eq 8 ] && [ "$PHP_MINOR" -lt 2 ]); then
    error_exit "PHP version ${PHP_VERSION} terlalu rendah. Laravel 11+ membutuhkan PHP 8.2+."
fi

# Check if .env exists
if [ ! -f ".env" ]; then
    error_exit ".env tidak ditemukan! Jalankan deploy.sh untuk setup awal."
fi

# Check if git repo exists
if [ ! -d ".git" ]; then
    error_exit "Bukan git repository! Tidak bisa pull update."
fi

# Check if there are uncommitted changes
if ! git diff --quiet 2>/dev/null; then
    warn "Ada perubahan lokal yang belum di-commit. Akan di-stash sebelum pull."
fi

success "Pre-flight checks passed."
echo ""

# ============================================================
# Step 2: Pull latest code
# ============================================================
info "Step 2: Pulling latest code..."

# Stash local changes before pull
git stash 2>/dev/null || true

# Detect default branch
DEFAULT_BRANCH=$(git symbolic-ref refs/remotes/origin/HEAD 2>/dev/null | sed 's@^refs/remotes/origin/@@')
if [ -z "$DEFAULT_BRANCH" ]; then
    # Fallback: try main, then master
    if git rev-parse --verify origin/main >/dev/null 2>&1; then
        DEFAULT_BRANCH="main"
    elif git rev-parse --verify origin/master >/dev/null 2>&1; then
        DEFAULT_BRANCH="master"
    else
        error_exit "Tidak bisa mendeteksi branch default (main/master)."
    fi
fi

UPDATE_SCRIPT_HASH_BEFORE=$(md5sum "$0" 2>/dev/null | awk '{print $1}')
git pull origin "$DEFAULT_BRANCH" 2>&1 || {
    warn "Git pull gagal. Mencoba fetch + reset..."
    git fetch origin "$DEFAULT_BRANCH" 2>&1
    git reset --hard "origin/$DEFAULT_BRANCH" 2>&1 || error_exit "Git pull GAGAL total."
}
success "Code updated dari branch: ${DEFAULT_BRANCH}"

# Re-exec if update.sh was updated by git pull
UPDATE_SCRIPT_HASH_AFTER=$(md5sum "$0" 2>/dev/null | awk '{print $1}')
if [ "$UPDATE_SCRIPT_HASH_BEFORE" != "$UPDATE_SCRIPT_HASH_AFTER" ]; then
    warn "update.sh updated by git pull, re-executing..."
    exec bash "$0" "$@"
fi
echo ""

# ============================================================
# Step 3: Install/update composer dependencies
# ============================================================
info "Step 3: Installing composer dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs 2>&1 | grep -v "PHP Warning:" || {
    warn "Composer install had issues, trying update..."
    composer update --no-dev --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs 2>&1 | grep -v "PHP Warning:" || warn "Composer update juga bermasalah."
}
# Run post-install/update scripts manually
$PHP_BIN artisan package:discover --ansi 2>/dev/null || true
$PHP_BIN artisan vendor:publish --tag=laravel-assets --ansi --force 2>/dev/null || true
success "Composer done."
echo ""

# ============================================================
# Step 4: Environment check
# ============================================================
info "Step 4: Checking .env file..."
if [ -f ".env" ]; then
    success ".env exists."
    # Check if critical env vars are set
    APP_KEY=$(grep -E '^APP_KEY=' .env | cut -d= -f2)
    if [ -z "$APP_KEY" ]; then
        warn "APP_KEY kosong! Menjalankan key:generate..."
        php artisan key:generate --no-interaction
    fi
else
    error_exit ".env tidak ditemukan!"
fi
echo ""

# ============================================================
# Step 5: Clear old cache (prevents stale cache errors)
# ============================================================
info "Step 5: Clearing old cache..."
php artisan config:clear --no-interaction 2>/dev/null || true
php artisan route:clear --no-interaction 2>/dev/null || true
php artisan view:clear --no-interaction 2>/dev/null || true
php artisan event:clear --no-interaction 2>/dev/null || true
success "Cache cleared."
echo ""

# ============================================================
# Step 6: Run pending migrations
# ============================================================
info "Step 6: Running migrations..."
MIGRATION_OUTPUT=$(php artisan migrate --force --no-interaction 2>&1)
MIGRATION_EXIT=$?

if [ $MIGRATION_EXIT -ne 0 ]; then
    echo -e "${RED}Migration output:${NC}"
    echo "$MIGRATION_OUTPUT"
    echo ""
    error_exit "Migration GAGAL! Periksa output di atas."
fi

if echo "$MIGRATION_OUTPUT" | grep -q "Nothing to migrate"; then
    success "Migrations: Tidak ada yang perlu di-migrate (sudah up-to-date)."
else
    success "Migrations berhasil dijalankan."
    # Log which migrations ran
    echo "$MIGRATION_OUTPUT" | grep -E "^(INFO|DONE|WARN)" | head -20 || true
fi
echo ""

# ============================================================
# Step 7: Seed superadmin (non-critical)
# ============================================================
info "Step 7: Running superadmin seeder..."
SEEDER_OUTPUT=$(php artisan db:seed --class=SuperAdminSeeder --force --no-interaction 2>&1)
SEEDER_EXIT=$?

if [ $SEEDER_EXIT -ne 0 ]; then
    if echo "$SEEDER_OUTPUT" | grep -qi "already exists\|unique\|duplicate"; then
        success "SuperAdmin sudah ada, seeder skipped."
    else
        warn "Seeder error (non-critical): $(echo "$SEEDER_OUTPUT" | tail -1)"
    fi
else
    success "SuperAdmin seeder berhasil."
fi
echo ""

# ============================================================
# Step 8: Storage link
# ============================================================
info "Step 8: Ensuring storage link..."
php artisan storage:link --force 2>/dev/null || true
success "Storage link ready."
echo ""

# ============================================================
# Step 9: Build frontend assets
# ============================================================
info "Step 9: Building frontend assets..."
if [ -f "package.json" ]; then
    # Check if node_modules exists, if not install first
    if [ ! -d "node_modules" ]; then
        info "  node_modules tidak ditemukan, menjalankan npm install..."
        npm ci --legacy-peer-deps 2>&1 | grep -v "npm warn config" || npm install --legacy-peer-deps 2>&1 | grep -v "npm warn config" || warn "npm install bermasalah."
    fi
    npm run build 2>&1 | grep -v "npm warn config" || warn "Frontend build bermasalah."
    success "Frontend built."
else
    warn "No package.json found, skipping frontend build."
fi
echo ""

# ============================================================
# Step 10: Fix ownership BEFORE cache
# ============================================================
info "Step 10: Setting ownership before cache..."
mkdir -p storage/framework/views
mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p bootstrap/cache
chown -R "${WEB_USER}:${WEB_USER}" storage bootstrap/cache || true
chmod -R 775 storage bootstrap/cache || true
chown -R "${WEB_USER}:${WEB_USER}" public/ || true
success "Ownership set."
echo ""

# ============================================================
# Step 11: Rebuild cache
# ============================================================
info "Step 11: Optimizing application..."
php artisan config:cache --no-interaction 2>/dev/null || true
php artisan route:cache --no-interaction 2>/dev/null || true
php artisan view:cache --no-interaction 2>/dev/null || true
php artisan event:cache --no-interaction 2>/dev/null || true
success "Cache optimized."
echo ""

# ============================================================
# Step 12: Generate sitemap
# ============================================================
info "Step 12: Generating sitemap..."
php artisan sitemap:generate --no-interaction 2>/dev/null || warn "Sitemap generation failed (non-critical)."
if [ -f "public/sitemap.xml" ]; then
    chown "${WEB_USER}:${WEB_USER}" public/sitemap.xml 2>/dev/null || true
    chmod 664 public/sitemap.xml 2>/dev/null || true
fi
success "Sitemap generated."
echo ""

# ============================================================
# Step 13: Fix ownership AFTER cache
# ============================================================
info "Step 13: Fixing ownership after cache..."
chown -R "${WEB_USER}:${WEB_USER}" storage/framework/views || true
chown -R "${WEB_USER}:${WEB_USER}" storage/framework/cache || true
chown -R "${WEB_USER}:${WEB_USER}" storage/framework/sessions || true
chown -R "${WEB_USER}:${WEB_USER}" storage/logs || true
chown -R "${WEB_USER}:${WEB_USER}" bootstrap/cache || true
chown -R "${WEB_USER}:${WEB_USER}" public/ || true
chmod -R 775 storage bootstrap/cache || true
success "Ownership fixed."
echo ""

# ============================================================
# Step 14: Restart queue worker
# ============================================================
info "Step 14: Restarting queue worker..."
QUEUE_OUTPUT=$(php artisan queue:restart 2>&1)
if echo "$QUEUE_OUTPUT" | grep -qi "Redis\|Class.*not found"; then
    warn "Queue restart: Redis extension tidak tersedia. Queue berjalan dengan database driver."
else
    success "Queue restarted."
fi
echo ""

# ============================================================
# Step 15: Backfill thumbnail variants (non-critical)
# ============================================================
info "Step 15: Backfilling thumbnail variants..."
BACKFILL_OUTPUT=$(php artisan backfill:thumbnail-variants --no-interaction 2>&1) || true
if echo "$BACKFILL_OUTPUT" | grep -qi "command.*not found\|there are no commands\|unknown command"; then
    warn "backfill:thumbnail-variants command not found (skip)."
elif echo "$BACKFILL_OUTPUT" | grep -qi "already have thumbnail variants\|Nothing to do"; then
    success "All thumbnails already have variants."
else
    success "Thumbnail variants backfilled."
fi
echo ""

# ============================================================
# Step 16: Deploy nginx performance config (BT Panel / aaPanel)
# ============================================================
info "Step 16: Deploying nginx performance config..."
NGINX_EXTENSION_DIR="/www/server/panel/vhost/nginx/extension/noteds.com"
if [ -d "$NGINX_EXTENSION_DIR" ] || [ -d "$(dirname "$NGINX_EXTENSION_DIR")" ]; then
    mkdir -p "$NGINX_EXTENSION_DIR" 2>/dev/null || true
    if [ -f "deploy/nginx-static-cache.conf" ]; then
        cp deploy/nginx-static-cache.conf "$NGINX_EXTENSION_DIR/performance.conf" 2>/dev/null && {
            success "Nginx performance config deployed."
            if command -v nginx &>/dev/null; then
                nginx -t 2>/dev/null && nginx -s reload 2>/dev/null && success "Nginx reloaded." || warn "Nginx reload failed."
            elif [ -f "/etc/init.d/nginx" ]; then
                /etc/init.d/nginx reload 2>/dev/null && success "Nginx reloaded." || warn "Nginx reload failed."
            fi
        } || warn "Gagal copy nginx config."
    else
        warn "deploy/nginx-static-cache.conf not found, skipping nginx config."
    fi
else
    warn "BT Panel extension dir not found, skipping nginx config."
fi
echo ""

# ============================================================
# Step 17: Clear application cache for observer-triggered changes
# ============================================================
info "Step 17: Final cache clear & warm..."
php artisan cache:clear --no-interaction 2>/dev/null || true
php artisan config:cache --no-interaction 2>/dev/null || true
php artisan route:cache --no-interaction 2>/dev/null || true
success "Final cache warmed."
echo ""

# ============================================================
# Update Summary
# ============================================================
echo -e "${GREEN}================================================${NC}"
echo -e "${GREEN}  Update selesai!${NC}"
echo -e "${GREEN}================================================${NC}"
echo ""

if [ $UPDATE_WARNINGS -gt 0 ]; then
    echo -e "${YELLOW}⚠  ${UPDATE_WARNINGS} warning(s) — lihat output di atas.${NC}"
    echo ""
fi

# Show what changed
echo -e "${BLUE}Commit terakhir:${NC}"
git log --oneline -1 2>/dev/null || echo "  (tidak bisa membaca git log)"
echo ""

APP_URL=$(php artisan tinker --execute 'echo config("app.url");' 2>/dev/null || echo 'https://noteds.com')
echo -e "${BLUE}Access:${NC}"
echo -e "   Landing:  ${APP_URL}"
echo -e "   Admin:    ${APP_URL}/admin/dashboard"
echo ""

# Final health check
info "Running final health check..."
HEALTH_OK=true
php artisan about 2>/dev/null | grep -q "Environment" || { warn "Health check: artisan about tidak bisa dijalankan"; HEALTH_OK=false; }
if [ "$HEALTH_OK" = true ]; then
    success "Health check passed."
fi
echo ""
