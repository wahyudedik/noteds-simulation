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
# 5. Backup database (hanya bila ada migrasi pending)
# 6. Run pending migrations
# 7. Seed superadmin (non-critical)
# 8. Storage link
# 9. Build frontend assets (fatal bila gagal)
# 10. Fix ownership & permissions
# 11. Rebuild cache
# 12. Generate sitemap
# 13. Fix ownership after cache
# 14. Restart queue worker
# 15. Backfill thumbnail variants
# 16. Reload PHP-FPM / opcache
# 17. Deploy nginx performance config
# 18. Final cache clear & warm
# 19. Final health check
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

# Jangan pernah menggantung menunggu prompt kredensial git saat pull
export GIT_TERMINAL_PROMPT=0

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

# Abaikan perubahan mode file (chmod) yang dilakukan script ini sendiri.
# Tanpa ini, `chmod -R 775 storage` membuat .gitignore yang di-track
# terlihat "dirty" dan memicu `git stash` baru di setiap deploy.
git config core.fileMode false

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

# Stash local changes before pull (dicatat agar bisa diingatkan di akhir)
STASH_REF_BEFORE=$(git rev-parse -q --verify refs/stash 2>/dev/null || echo "")
git stash 2>/dev/null || true
STASH_REF_AFTER=$(git rev-parse -q --verify refs/stash 2>/dev/null || echo "")
STASH_CREATED=false
if [ -n "$STASH_REF_AFTER" ] && [ "$STASH_REF_BEFORE" != "$STASH_REF_AFTER" ]; then
    STASH_CREATED=true
fi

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

if [ "$STASH_CREATED" = true ]; then
    warn "Perubahan lokal di-stash. Tinjau 'git stash list' lalu terapkan manual dengan 'git stash pop' bila masih diperlukan."
fi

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
# Step 6: Backup database sebelum migrasi
# ============================================================
info "Step 6: Backing up database before migration..."

BACKUP_DIR="storage/backups"
BACKUP_KEEP=5
mkdir -p "$BACKUP_DIR" 2>/dev/null || true

# Baca nilai .env: buang kutip, karakter CR (file CRLF) dan spasi di ujung
env_value() {
    grep -E "^$1=" .env 2>/dev/null | head -1 | cut -d= -f2- | tr -d '"' | tr -d "'" | tr -d '\r' | sed -e 's/[[:space:]]*$//'
}

DB_DRIVER=$(env_value DB_CONNECTION)
DB_DRIVER=${DB_DRIVER:-sqlite}

# Backup hanya diperlukan bila memang ada migrasi yang akan dijalankan
MIGRATION_STATUS=$(php artisan migrate:status --no-interaction 2>/dev/null || true)
if [ -z "$MIGRATION_STATUS" ]; then
    warn "Status migrasi tidak bisa dibaca - backup tetap dibuat untuk keamanan."
elif echo "$MIGRATION_STATUS" | grep -qi "pending"; then
    info "  Migrasi pending terdeteksi - membuat backup..."
else
    info "  Tidak ada migrasi pending - backup dilewati."
    DB_DRIVER="skip"
fi

case "$DB_DRIVER" in
    mysql|mariadb)
        if ! command -v mysqldump >/dev/null 2>&1; then
            warn "mysqldump tidak tersedia. Backup database DILEWATI - buat backup manual sebelum migrasi!"
        else
            DB_HOST=$(env_value DB_HOST)
            DB_PORT=$(env_value DB_PORT)
            DB_DATABASE=$(env_value DB_DATABASE)
            DB_USERNAME=$(env_value DB_USERNAME)
            DB_PASSWORD=$(env_value DB_PASSWORD)
            DB_HOST=${DB_HOST:-127.0.0.1}
            DB_PORT=${DB_PORT:-3306}
            DB_USERNAME=${DB_USERNAME:-root}

            BACKUP_BASE="${BACKUP_DIR}/pre-migrate-$(date +%Y%m%d-%H%M%S)"
            # MYSQL_PWD dipakai agar password tidak muncul di process list (ps)
            if MYSQL_PWD="$DB_PASSWORD" mysqldump \
                --single-transaction --quick --skip-lock-tables \
                -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" "$DB_DATABASE" \
                > "${BACKUP_BASE}.sql" 2> "${BACKUP_BASE}.err"; then
                if gzip -f "${BACKUP_BASE}.sql" 2>/dev/null && [ -s "${BACKUP_BASE}.sql.gz" ]; then
                    success "Backup database: ${BACKUP_BASE}.sql.gz"
                    rm -f "${BACKUP_BASE}.err"
                    # Simpan hanya N backup terakhir
                    ls -1t "${BACKUP_DIR}"/pre-migrate-*.sql.gz 2>/dev/null | tail -n +$((BACKUP_KEEP + 1)) | xargs -r rm -f 2>/dev/null || true
                else
                    rm -f "${BACKUP_BASE}.sql" "${BACKUP_BASE}.sql.gz"
                    warn "Kompresi backup gagal. Buat backup manual sebelum melanjutkan."
                fi
            else
                warn "Backup database GAGAL: $(tail -1 "${BACKUP_BASE}.err" 2>/dev/null || echo 'unknown error')"
                rm -f "${BACKUP_BASE}.sql"
                warn "Dump parsial dihapus. Pastikan tersedia backup lain sebelum migrasi."
            fi
        fi
        ;;
    sqlite)
        DB_SQLITE=$(env_value DB_DATABASE)
        DB_SQLITE=${DB_SQLITE:-database/database.sqlite}
        if [ -f "$DB_SQLITE" ]; then
            BACKUP_FILE="${BACKUP_DIR}/pre-migrate-$(date +%Y%m%d-%H%M%S).sqlite"
            if cp "$DB_SQLITE" "$BACKUP_FILE"; then
                success "Backup SQLite: $BACKUP_FILE"
                ls -1t "${BACKUP_DIR}"/pre-migrate-*.sqlite 2>/dev/null | tail -n +$((BACKUP_KEEP + 1)) | xargs -r rm -f 2>/dev/null || true
            else
                warn "Backup SQLite gagal."
            fi
        else
            warn "File SQLite tidak ditemukan: ${DB_SQLITE} - backup dilewati."
        fi
        ;;
    skip)
        ;;
    *)
        warn "Driver database '${DB_DRIVER}' tidak dikenali - backup dilewati."
        ;;
esac
echo ""

# ============================================================
# Step 7: Run pending migrations
# ============================================================
info "Step 7: Running migrations..."
# Catatan: `set -e` + trap ERR mematikan script sebelum `$?` terbaca,
# jadi status command WAJIB dicek dengan pola `if ! VAR=$(cmd)`.
if ! MIGRATION_OUTPUT=$(php artisan migrate --force --no-interaction 2>&1); then
    echo -e "${RED}Migration output:${NC}"
    echo "$MIGRATION_OUTPUT"
    echo ""
    error_exit "Migration GAGAL! Periksa output di atas (backup ada di ${BACKUP_DIR})."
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
# Step 8: Seed superadmin (non-critical)
# ============================================================
info "Step 8: Running superadmin seeder..."
if ! SEEDER_OUTPUT=$(php artisan db:seed --class=SuperAdminSeeder --force --no-interaction 2>&1); then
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
# Step 9: Storage link
# ============================================================
info "Step 9: Ensuring storage link..."
php artisan storage:link --force 2>/dev/null || true
success "Storage link ready."
echo ""

# ============================================================
# Step 10: Build frontend assets (fatal bila gagal)
# ============================================================
info "Step 10: Building frontend assets..."
if [ -f "package.json" ]; then
    # Check if node_modules exists, if not install first
    if [ ! -d "node_modules" ]; then
        info "  node_modules tidak ditemukan, menjalankan npm ci..."
        if ! NPM_INSTALL_OUTPUT=$(npm ci --legacy-peer-deps 2>&1) && \
           ! NPM_INSTALL_OUTPUT=$(npm install --legacy-peer-deps 2>&1); then
            echo "$NPM_INSTALL_OUTPUT" | grep -v "npm warn config" || true
            error_exit "npm install GAGAL! Frontend assets tidak bisa dibangun."
        fi
        echo "$NPM_INSTALL_OUTPUT" | grep -v "npm warn config" || true
    fi

    # Build WAJIB berhasil — kalau gagal, class CSS baru tidak akan ada
    # di public/build dan UI akan tampil rusak di production.
    if ! BUILD_OUTPUT=$(npm run build 2>&1); then
        echo "$BUILD_OUTPUT" | grep -v "npm warn config" || true
        echo ""
        error_exit "Frontend build GAGAL! Perbaiki error di atas lalu jalankan ulang (aset lama masih dipakai)."
    fi
    echo "$BUILD_OUTPUT" | grep -v "npm warn config" || true
    success "Frontend built."
else
    warn "No package.json found, skipping frontend build."
fi
echo ""

# ============================================================
# Step 11: Fix ownership BEFORE cache
# ============================================================
info "Step 11: Setting ownership before cache..."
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
# Step 12: Rebuild cache
# ============================================================
info "Step 12: Optimizing application..."
php artisan config:cache --no-interaction 2>/dev/null || true
php artisan route:cache --no-interaction 2>/dev/null || true
php artisan view:cache --no-interaction 2>/dev/null || true
php artisan event:cache --no-interaction 2>/dev/null || true
success "Cache optimized."
echo ""

# ============================================================
# Step 13: Generate sitemap
# ============================================================
info "Step 13: Generating sitemap..."
php artisan sitemap:generate --no-interaction 2>/dev/null || warn "Sitemap generation failed (non-critical)."
if [ -f "public/sitemap.xml" ]; then
    chown "${WEB_USER}:${WEB_USER}" public/sitemap.xml 2>/dev/null || true
    chmod 664 public/sitemap.xml 2>/dev/null || true
fi
success "Sitemap generated."
echo ""

# ============================================================
# Step 14: Fix ownership AFTER cache
# ============================================================
info "Step 14: Fixing ownership after cache..."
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
# Step 15: Restart queue worker
# ============================================================
info "Step 15: Restarting queue worker..."
QUEUE_OUTPUT=$(php artisan queue:restart 2>&1)
if echo "$QUEUE_OUTPUT" | grep -qi "Redis\|Class.*not found"; then
    warn "Queue restart: Redis extension tidak tersedia. Queue berjalan dengan database driver."
else
    success "Queue restarted."
fi
echo ""

# ============================================================
# Step 16: Backfill thumbnail variants (non-critical)
# ============================================================
info "Step 16: Backfilling thumbnail variants..."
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
# Step 17: Reload PHP-FPM (flush opcache)
# ============================================================
# Tanpa reload, opcache PHP bisa tetap menyajikan bytecode lama sehingga
# kelas/file PHP baru (service, command, controller) terlihat "tidak ada"
# sampai FPM di-reload manual.
#
# PENTING: pemilihan FPM harus version-aware. Server aaPanel/BT Panel sering
# punya banyak versi PHP terpasang (php-fpm-72, php-fpm-74, php-fpm-84, ...).
# Me-reload init script pertama yang ditemukan bisa me-reload versi PHP yang
# salah, sehingga opcache PHP aplikasi TIDAK ter-flush.
info "Step 17: Reloading PHP-FPM..."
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
    warn "PHP-FPM tidak bisa di-reload otomatis. Jalankan manual: 'systemctl reload php${PHP_VERSION_SHORT}-fpm' atau '/etc/init.d/php-fpm-${PHP_VERSION_COMPACT} reload' agar file PHP baru aktif."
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

# ============================================================
# Step 18: Deploy nginx performance config (BT Panel / aaPanel)
# ============================================================
info "Step 18: Deploying nginx performance config..."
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
# Step 19: Clear application cache for observer-triggered changes
# ============================================================
info "Step 19: Final cache clear & warm..."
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

# Tunjukkan backup database terakhir (bila ada)
LAST_BACKUP=$(ls -1t storage/backups/pre-migrate-* 2>/dev/null | head -1)
if [ -n "$LAST_BACKUP" ]; then
    echo -e "${BLUE}Backup terakhir:${NC} ${LAST_BACKUP}"
    echo -e "  Rollback bila perlu: restore file di atas sebelum menjalankan migrasi ulang."
    echo ""
fi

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
