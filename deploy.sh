#!/bin/bash

# ============================================================
# NotEDs Simulation - Deployment Script
# ============================================================
# chmod +x deploy.sh
# Usage: bash deploy.sh
#
# Script ini akan:
# 0. Pre-flight checks (PHP extensions, disk space, etc.)
# 1. Pull latest code dari git
# 2. Install dependencies (composer & npm)
# 3. Run migration
# 4. Build frontend assets
# 5. Restart queue worker
# 6. Clear & rebuild cache
# ============================================================

# Exit on error — tapi setiap critical step punya handler sendiri
set -e
trap 'echo -e "${RED}Deploy GAGAL di baris $LINENO!${NC}"; exit 1' ERR

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Error tracking
DEPLOY_ERRORS=0
DEPLOY_WARNINGS=0

# Helper functions
error_exit() {
    echo -e "${RED}FATAL: $1${NC}"
    echo -e "${RED}Deployment dihentikan. Perbaiki error di atas lalu jalankan ulang.${NC}"
    exit 1
}

warn() {
    echo -e "${YELLOW}WARNING: $1${NC}"
    DEPLOY_WARNINGS=$((DEPLOY_WARNINGS + 1))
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
# Detect custom PHP binary paths (aaPanel, custom builds, etc.)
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
# 'composer' command on aaPanel uses system PHP 8.3 by default,
# but we need PHP 8.4 for Laravel 13 / Symfony 8.x compatibility.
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
echo -e "${BLUE}  NotEDs Simulation - Deployment Script${NC}"
echo -e "${BLUE}================================================${NC}"
echo ""

# Navigate to project directory
cd "$PROJECT_DIR" || error_exit "Tidak bisa masuk ke directory: $PROJECT_DIR"
echo -e "${YELLOW}Working directory: $(pwd)${NC}"
echo ""

# Detect web server user (www-data, www, apache, nginx, etc.)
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
    warn "Jika encounter permission atau 500 errors, jalankan: sudo bash deploy.sh"
fi
echo ""

# ============================================================
# Pre-flight Checks — Validasi environment sebelum deploy
# ============================================================
info "Step 0: Pre-flight checks..."

# Check required PHP extensions
MISSING_EXTENSIONS=()
REQUIRED_EXTENSIONS=("pdo_mysql" "mbstring" "openssl" "tokenizer" "xml" "ctype" "json" "bcmath" "fileinfo" "gd" "zip")

for ext in "${REQUIRED_EXTENSIONS[@]}"; do
    if ! php -m 2>/dev/null | grep -qi "^${ext}$"; then
        MISSING_EXTENSIONS+=("$ext")
    fi
done

if [ ${#MISSING_EXTENSIONS[@]} -gt 0 ]; then
    error_exit "PHP extension yang WAJIB tidak terinstall: ${MISSING_EXTENSIONS[*]}\n\nPHP binary: ${PHP_BIN}\n\nCara install:\n  Ubuntu/Debian: sudo apt install php$($PHP_BIN -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')-${MISSING_EXTENSIONS[*]// /-} \n  Atau: sudo apt install php-mysql php-mbstring php-xml php-gd php-zip php-bcmath\n  lalu restart web server."
fi

# Check optional but recommended extensions
OPTIONAL_MISSING=()
OPTIONAL_EXTENSIONS=("redis" "memcached" "imagick")

for ext in "${OPTIONAL_EXTENSIONS[@]}"; do
    if ! php -m 2>/dev/null | grep -qi "^${ext}$"; then
        OPTIONAL_MISSING+=("$ext")
    fi
done

if [ ${#OPTIONAL_MISSING[@]} -gt 0 ]; then
    warn "PHP extension optional tidak terinstall: ${OPTIONAL_MISSING[*]} (queue/cache mungkin terbatas)"
fi

# Check disk space (minimum 500MB free)
AVAILABLE_MB=$(df -m "$PROJECT_DIR" | awk 'NR==2 {print $4}')
if [ -n "$AVAILABLE_MB" ] && [ "$AVAILABLE_MB" -lt 500 ]; then
    warn "Disk space rendah: ${AVAILABLE_MB}MB tersisa (minimum 500MB disarankan)"
fi

# Check PHP version (minimum 8.2 for Laravel 11+)
PHP_VERSION=$(php -r 'echo PHP_VERSION;' 2>/dev/null || echo "0")
PHP_MAJOR=$(echo "$PHP_VERSION" | cut -d. -f1)
PHP_MINOR=$(echo "$PHP_VERSION" | cut -d. -f2)
if [ "$PHP_MAJOR" -lt 8 ] || ([ "$PHP_MAJOR" -eq 8 ] && [ "$PHP_MINOR" -lt 2 ]); then
    error_exit "PHP version ${PHP_VERSION} terlalu rendah. Laravel 11+ membutuhkan PHP 8.2+."
fi

# Check if .env exists and has DB configured
if [ ! -f ".env" ]; then
    if [ -f ".env.example" ]; then
        warn ".env tidak ditemukan! Membuat dari .env.example — HARUS dikonfigurasi setelah deploy!"
    else
        error_exit ".env dan .env.example tidak ditemukan!"
    fi
fi

# Check database connectivity via PHP (non-interactive, no artisan needed)
if [ -f ".env" ]; then
    DB_DRIVER=$(grep -E '^DB_CONNECTION=' .env 2>/dev/null | cut -d= -f2 | tr -d '"' | tr -d "'")
    if [ "$DB_DRIVER" = "mysql" ] || [ "$DB_DRIVER" = "mariadb" ]; then
        info "  Mengecek koneksi database..."
        DB_TEST=$(php -r "
            \$env = parse_ini_file('.env');
            \$host = \$env['DB_HOST'] ?? '127.0.0.1';
            \$port = \$env['DB_PORT'] ?? '3306';
            \$db   = \$env['DB_DATABASE'] ?? '';
            \$user = \$env['DB_USERNAME'] ?? 'root';
            \$pass = \$env['DB_PASSWORD'] ?? '';
            try {
                \$pdo = new PDO('mysql:host='.\$host.';port='.\$port, \$user, \$pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                \$pdo->exec('CREATE DATABASE IF NOT EXISTS `'.\$db.'`');
                echo 'OK';
            } catch (Exception \$e) {
                echo 'FAIL:' . \$e->getMessage();
            }
        " 2>&1)

        if [[ "$DB_TEST" == FAIL:* ]]; then
            error_exit "Koneksi database GAGAL: ${DB_TEST#FAIL:}\n\nPastikan MySQL/MariaDB berjalan dan kredensial di .env benar."
        elif [ "$DB_TEST" != "OK" ]; then
            error_exit "Koneksi database GAGAL. Pastikan MySQL berjalan dan .env terkonfigurasi."
        fi
        success "  Database connection OK"
    fi
fi

# Abaikan perubahan mode file (chmod) yang dilakukan script ini sendiri.
# Tanpa ini, `chmod -R 775 storage` membuat .gitignore yang di-track
# terlihat "dirty" dan memicu `git stash` baru di setiap deploy.
if [ -d ".git" ]; then
    git config core.fileMode false 2>/dev/null || true
fi

success "Pre-flight checks passed."
echo ""

# Step 1: Create required directories & set permissions FIRST
info "Step 1: Preparing directories & permissions..."
mkdir -p storage/app/simulations
mkdir -p storage/app/private/simulations
mkdir -p storage/app/public/thumbnails
mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/framework/testing
mkdir -p storage/logs
mkdir -p bootstrap/cache
chmod -R 775 storage bootstrap/cache || true
chown -R "${WEB_USER}:${WEB_USER}" storage bootstrap/cache || true
success "Directories & permissions ready."
echo ""

# Step 2: Pull latest code
info "Step 2: Pulling latest code..."
DEPLOY_SCRIPT_HASH_BEFORE=$(md5sum "$0" 2>/dev/null | awk '{print $1}')
if [ -d ".git" ]; then
    # Check if any remote is configured
    GIT_REMOTE=$(git remote 2>/dev/null | head -1)
    if [ -n "$GIT_REMOTE" ]; then
        # Stash local changes before pull (aman, bisa di-restore)
        git stash 2>/dev/null || true
        git pull "$GIT_REMOTE" main 2>/dev/null || git pull "$GIT_REMOTE" master 2>/dev/null || {
            warn "Git pull gagal dari remote '${GIT_REMOTE}'."
        }
        success "Code updated."
    else
        info "  Tidak ada git remote, skip pull (code di-deploy langsung)."
    fi
else
    info "  Bukan git repository, skip pull."
fi

# Re-exec if deploy.sh was updated by git pull
DEPLOY_SCRIPT_HASH_AFTER=$(md5sum "$0" 2>/dev/null | awk '{print $1}')
if [ "$DEPLOY_SCRIPT_HASH_BEFORE" != "$DEPLOY_SCRIPT_HASH_AFTER" ]; then
    warn "deploy.sh updated by git pull, re-executing..."
    exec bash "$0" "$@"
fi
echo ""

# Step 3: Install PHP dependencies
# Use --no-scripts to avoid post-update-cmd errors (e.g. laravel/boost not installed in production)
# Use --ignore-platform-reqs to handle PHP version mismatch between dev and production
info "Step 3: Installing composer dependencies..."
# Suppress PHP warnings (e.g. mbstring already loaded) from Composer output
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs 2>&1 | grep -v "PHP Warning:" || {
    warn "Composer install had issues, trying update..."
    composer update --no-dev --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs 2>&1 | grep -v "PHP Warning:" || warn "Composer update juga bermasalah."
}
# Run post-install/update scripts manually (package:discover, vendor:publish, etc.)
# Skip boost:update as it's only available in dev environment
$PHP_BIN artisan package:discover --ansi 2>/dev/null || true
$PHP_BIN artisan vendor:publish --tag=laravel-assets --ansi --force 2>/dev/null || true
success "Composer done."
echo ""

# Step 4: Environment setup
info "Step 4: Checking .env file..."
if [ ! -f ".env" ]; then
    cp .env.example .env
    php artisan key:generate --no-interaction
    warn ".env file created from .env.example. HARUS dikonfigurasi!"
else
    success ".env exists."
fi
echo ""

# Step 5: Clear old cache FIRST (prevents stale cache errors)
info "Step 5: Clearing old cache..."
php artisan config:clear --no-interaction 2>/dev/null || true
php artisan route:clear --no-interaction 2>/dev/null || true
php artisan view:clear --no-interaction 2>/dev/null || true
php artisan event:clear --no-interaction 2>/dev/null || true
success "Cache cleared."
echo ""

# Step 6: Run migrations (CRITICAL — gagal = stop)
info "Step 6: Running migrations..."
# Catatan: `set -e` + trap ERR mematikan script sebelum `$?` terbaca,
# jadi status command WAJIB dicek dengan pola `if ! VAR=$(cmd)`.
if ! MIGRATION_OUTPUT=$(php artisan migrate --force --no-interaction 2>&1); then
    echo -e "${RED}Migration output:${NC}"
    echo "$MIGRATION_OUTPUT"
    echo ""
    error_exit "Migration GAGAL! Aplikasi tidak bisa berjalan tanpa database schema yang benar.\n\nKemungkinan penyebab:\n  1. MySQL/MariaDB tidak berjalan\n  2. PHP extension pdo_mysql tidak terinstall\n  3. Kredensial database di .env salah\n  4. User database tidak punya hak akses"
fi

# Check if there are pending migrations
if echo "$MIGRATION_OUTPUT" | grep -q "Nothing to migrate"; then
    success "Migrations: Tidak ada yang perlu di-migrate (sudah up-to-date)."
else
    success "Migrations berhasil dijalankan."
fi
echo ""

# Step 7: Seed superadmin (tidak critical — superadmin mungkin sudah ada)
info "Step 7: Running superadmin seeder..."
if ! SEEDER_OUTPUT=$(php artisan db:seed --class=SuperAdminSeeder --force --no-interaction 2>&1); then
    # Cek apakah error karena "already exists" (ini normal)
    if echo "$SEEDER_OUTPUT" | grep -qi "already exists\|unique\|duplicate"; then
        success "SuperAdmin sudah ada, seeder skipped."
    else
        warn "Seeder error (non-critical): $(echo "$SEEDER_OUTPUT" | tail -1)"
    fi
else
    success "SuperAdmin seeder berhasil."
fi
echo ""

# Step 8: Storage link
info "Step 8: Creating storage link..."
php artisan storage:link --force 2>/dev/null || true
success "Storage link ready."
echo ""

# Step 9: Install npm dependencies & build (FATAL bila gagal)
info "Step 9: Building frontend assets..."
if [ -f "package.json" ]; then
    # Suppress deprecated npm config warnings (e.g. init.module)
    if ! NPM_INSTALL_OUTPUT=$(npm ci --legacy-peer-deps 2>&1) && \
       ! NPM_INSTALL_OUTPUT=$(npm install --legacy-peer-deps 2>&1); then
        echo "$NPM_INSTALL_OUTPUT" | grep -v "npm warn config" || true
        error_exit "npm install GAGAL! Frontend assets tidak bisa dibangun."
    fi
    echo "$NPM_INSTALL_OUTPUT" | grep -v "npm warn config" || true

    # Build WAJIB berhasil — tanpa manifest Vite, semua halaman akan error 500.
    if ! BUILD_OUTPUT=$(npm run build 2>&1); then
        echo "$BUILD_OUTPUT" | grep -v "npm warn config" || true
        echo ""
        error_exit "Frontend build GAGAL! Vite manifest tidak terbentuk sehingga semua halaman akan error 500."
    fi
    echo "$BUILD_OUTPUT" | grep -v "npm warn config" || true
    success "Frontend built."
else
    warn "No package.json found, skipping frontend build."
fi
echo ""

# Step 10: Fix ownership BEFORE cache (so cache files are owned by web user)
info "Step 10: Setting ownership before cache..."
mkdir -p storage/framework/views
mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p bootstrap/cache
chown -R "${WEB_USER}:${WEB_USER}" storage bootstrap/cache || true
chmod -R 775 storage bootstrap/cache || true
# Ensure public directory is writable for sitemap.xml and build artifacts
chown -R "${WEB_USER}:${WEB_USER}" public/ || true
success "Ownership set."
echo ""

# Step 11: Rebuild cache (as root, but chown after)
info "Step 11: Optimizing application..."
php artisan config:cache --no-interaction 2>/dev/null || true
php artisan route:cache --no-interaction 2>/dev/null || true
php artisan view:cache --no-interaction 2>/dev/null || true
php artisan event:cache --no-interaction 2>/dev/null || true
success "Cache optimized."
echo ""

# Step 12: Generate sitemap.xml (after cache is warm, before ownership fix)
info "Step 12: Generating sitemap..."
php artisan sitemap:generate --no-interaction 2>/dev/null || warn "Sitemap generation failed (non-critical)."
# Ensure sitemap.xml is writable by web server on future observer-triggered regenerations
if [ -f "public/sitemap.xml" ]; then
    chown "${WEB_USER}:${WEB_USER}" public/sitemap.xml 2>/dev/null || true
    chmod 664 public/sitemap.xml 2>/dev/null || true
fi
success "Sitemap generated."
echo ""

# Step 13: Fix ownership AFTER cache (files created by root need web user ownership)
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

# Step 14: Restart queue worker
info "Step 14: Restarting queue worker..."
QUEUE_OUTPUT=$(php artisan queue:restart 2>&1)
if echo "$QUEUE_OUTPUT" | grep -qi "Redis\|Class.*not found"; then
    warn "Queue restart: Redis extension tidak tersedia. Queue berjalan dengan database driver."
else
    success "Queue restarted."
fi
echo ""

# Step 15: Backfill thumbnail variants for existing simulations
info "Step 15: Backfilling thumbnail variants..."
BACKFILL_OUTPUT=$(php artisan backfill:thumbnail-variants --no-interaction 2>&1) || true
if echo "$BACKFILL_OUTPUT" | grep -qi "command.*not found\|there are no commands\|unknown command"; then
    warn "backfill:thumbnail-variants command not found (first deploy? skip — thumbnails will be generated on next upload)."
elif echo "$BACKFILL_OUTPUT" | grep -qi "already have thumbnail variants\|Nothing to do"; then
    success "All thumbnails already have variants — nothing to backfill."
else
    success "Thumbnail variants backfilled."
fi
echo ""

# Step 16: Reload PHP-FPM (flush opcache)
# Tanpa reload, opcache PHP bisa tetap menyajikan bytecode lama sehingga
# kelas/file PHP baru (service, command, controller) terlihat "tidak ada".
#
# PENTING: pemilihan FPM harus version-aware. Server aaPanel/BT Panel sering
# punya banyak versi PHP terpasang (php-fpm-72, php-fpm-74, php-fpm-84, ...).
# Me-reload init script pertama yang ditemukan bisa me-reload versi PHP yang
# salah, sehingga opcache PHP aplikasi TIDAK ter-flush.
info "Step 16: Reloading PHP-FPM..."
PHP_FPM_RELOADED=false
PHP_VERSION_SHORT=$(echo "$PHP_VERSION" | cut -d. -f1,2)
PHP_VERSION_COMPACT=$(printf '%s' "$PHP_VERSION_SHORT" | tr -d '.')
PHP_FPM_SERVICE=""

# 1) aaPanel/BT Panel init script yang versinya PERSIS cocok: /etc/init.d/php-fpm-84
FPM_INIT_SCRIPT="/etc/init.d/php-fpm-${PHP_VERSION_COMPACT}"
if [ -x "$FPM_INIT_SCRIPT" ]; then
    if "$FPM_INIT_SCRIPT" reload >/dev/null 2>&1; then
        PHP_FPM_SERVICE="php-fpm-${PHP_VERSION_COMPACT}"
        PHP_FPM_RELOADED=true
    fi
fi

# 2) systemd unit yang versinya cocok: php8.4-fpm (reload, fallback restart)
if [ "$PHP_FPM_RELOADED" = false ] && command -v systemctl >/dev/null 2>&1; then
    FPM_UNIT="php${PHP_VERSION_SHORT}-fpm"
    # Cek unit .service ada DAN sedang aktif sebelum reload
    if systemctl list-unit-files "${FPM_UNIT}.service" >/dev/null 2>&1 && \
       systemctl is-active --quiet "${FPM_UNIT}.service" 2>/dev/null; then
        if systemctl reload "${FPM_UNIT}" >/dev/null 2>&1 || systemctl restart "${FPM_UNIT}" >/dev/null 2>&1; then
            PHP_FPM_SERVICE="$FPM_UNIT"
            PHP_FPM_RELOADED=true
        fi
    fi
fi

# 3) Generic php-fpm: systemd (php-fpm.service) lalu `service` command
if [ "$PHP_FPM_RELOADED" = false ] && command -v systemctl >/dev/null 2>&1; then
    if systemctl list-unit-files "php-fpm.service" >/dev/null 2>&1 && \
       systemctl is-active --quiet "php-fpm.service" 2>/dev/null; then
        if systemctl reload php-fpm >/dev/null 2>&1 || systemctl restart php-fpm >/dev/null 2>&1; then
            PHP_FPM_SERVICE="php-fpm"
            PHP_FPM_RELOADED=true
        fi
    fi
fi
if [ "$PHP_FPM_RELOADED" = false ] && command -v service >/dev/null 2>&1; then
    if service php-fpm reload >/dev/null 2>&1; then
        PHP_FPM_SERVICE="php-fpm"
        PHP_FPM_RELOADED=true
    elif service "php${PHP_VERSION_SHORT}-fpm" reload >/dev/null 2>&1; then
        PHP_FPM_SERVICE="php${PHP_VERSION_SHORT}-fpm"
        PHP_FPM_RELOADED=true
    fi
fi

# 4) LAST RESORT: sapu init script lain. Versinya bisa saja tidak cocok
#    dengan PHP aplikasi, jadi selalu diberi peringatan eksplisit.
if [ "$PHP_FPM_RELOADED" = false ]; then
    for init_script in /etc/init.d/php-fpm-*; do
        [ -x "$init_script" ] || continue
        FPM_INIT_NAME=$(basename "$init_script")
        warn "Mencoba init script ${FPM_INIT_NAME} sebagai last resort — versinya mungkin TIDAK cocok dengan PHP aplikasi (${PHP_VERSION_SHORT})."
        if "$init_script" reload >/dev/null 2>&1; then
            PHP_FPM_SERVICE="$FPM_INIT_NAME"
            PHP_FPM_RELOADED=true
            break
        fi
    done
fi

if [ "$PHP_FPM_RELOADED" = false ]; then
    warn "PHP-FPM tidak bisa di-reload otomatis. Jalankan manual: 'systemctl reload php${PHP_VERSION_SHORT}-fpm' atau '/etc/init.d/php-fpm-${PHP_VERSION_COMPACT} reload'."
else
    # Verifikasi kecocokan versi antara service yang di-reload dan PHP aplikasi
    FPM_SERVICE_VERSION=$(printf '%s' "$PHP_FPM_SERVICE" | grep -oE '[0-9]+(\.[0-9]+)?' | head -n 1 || true)
    if [ -z "$FPM_SERVICE_VERSION" ] || \
       [ "$FPM_SERVICE_VERSION" = "$PHP_VERSION_COMPACT" ] || \
       [ "$FPM_SERVICE_VERSION" = "$PHP_VERSION_SHORT" ]; then
        success "PHP-FPM reloaded via ${PHP_FPM_SERVICE} (PHP ${PHP_VERSION_SHORT}) — opcache flushed."
    else
        warn "PHP-FPM yang di-reload (${PHP_FPM_SERVICE}) tidak sesuai versi PHP aplikasi (${PHP_VERSION_SHORT}). Jalankan manual: 'systemctl reload php${PHP_VERSION_SHORT}-fpm' atau '/etc/init.d/php-fpm-${PHP_VERSION_COMPACT} reload' untuk memastikan opcache PHP aplikasi ter-flush."
    fi
fi
echo ""

# Step 17: Deploy nginx performance config (BT Panel / aaPanel)
info "Step 17: Deploying nginx performance config..."
NGINX_EXTENSION_DIR="/www/server/panel/vhost/nginx/extension/noteds.com"
if [ -d "$NGINX_EXTENSION_DIR" ] || [ -d "$(dirname "$NGINX_EXTENSION_DIR")" ]; then
    mkdir -p "$NGINX_EXTENSION_DIR" 2>/dev/null || true
    if [ -f "deploy/nginx-static-cache.conf" ]; then
        cp deploy/nginx-static-cache.conf "$NGINX_EXTENSION_DIR/performance.conf" 2>/dev/null && {
            success "Nginx performance config deployed to $NGINX_EXTENSION_DIR/performance.conf"
            # Reload nginx to apply changes
            if command -v nginx &>/dev/null; then
                nginx -t 2>/dev/null && nginx -s reload 2>/dev/null && success "Nginx reloaded." || warn "Nginx reload failed — check config syntax."
            elif [ -f "/etc/init.d/nginx" ]; then
                /etc/init.d/nginx reload 2>/dev/null && success "Nginx reloaded." || warn "Nginx reload failed."
            fi
        } || warn "Gagal copy nginx config."
    else
        warn "deploy/nginx-static-cache.conf not found, skipping nginx config."
    fi
else
    warn "BT Panel extension dir not found ($NGINX_EXTENSION_DIR), skipping nginx config."
    warn "Manual: copy deploy/nginx-static-cache.conf ke nginx server block atau include path."
fi
echo ""

# ============================================================
# Deployment Summary
# ============================================================
echo -e "${GREEN}================================================${NC}"
echo -e "${GREEN}  Deployment selesai!${NC}"
echo -e "${GREEN}================================================${NC}"
echo ""

# Show warnings summary
if [ $DEPLOY_WARNINGS -gt 0 ]; then
    echo -e "${YELLOW}⚠  ${DEPLOY_WARNINGS} warning(s) — lihat output di atas.${NC}"
    echo ""
fi

echo -e "${YELLOW}Superadmin credentials:${NC}"
echo -e "   Email:    info@noteds.com"
echo -e "   Password: (lihat di .env atau database — TIDAK ditampilkan demi keamanan)"
echo ""
echo -e "${BLUE}Access:${NC}"
APP_URL=$(php artisan tinker --execute 'echo config("app.url");' 2>/dev/null || echo 'http://noteds.com')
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
