<?php

/**
 * Guard-rail tests untuk script deployment.
 *
 * Script ini hanya berjalan di Linux, jadi tidak dieksekusi di test suite.
 * Yang diuji adalah kontrak isi script: setiap hardening yang sudah disepakati
 * harus tetap ada agar tidak hilang tanpa sengaja di perubahan berikutnya.
 */
function deploymentScriptContents(string $script): string
{
    $path = base_path($script);

    expect(file_exists($path))->toBeTrue();

    return file_get_contents($path);
}

function updateScriptContents(): string
{
    return deploymentScriptContents('update.sh');
}

it('memiliki backup database sebelum menjalankan migrasi', function () {
    $script = updateScriptContents();

    // Urutan wajib: backup muncul sebelum `artisan migrate --force`
    $backupPosition = strpos($script, 'Backing up database before migration');
    $migratePosition = strpos($script, 'php artisan migrate --force');

    expect($backupPosition)->not->toBeFalse()
        ->and($migratePosition)->not->toBeFalse()
        ->and($backupPosition)->toBeLessThan($migratePosition);

    expect($script)->toContain('mysqldump')
        ->and($script)->toContain('--single-transaction')
        ->and($script)->toContain('MYSQL_PWD="$DB_PASSWORD"')
        ->and($script)->toContain('BACKUP_DIR="storage/backups"')
        ->and($script)->toContain('ls -1t "${BACKUP_DIR}"/pre-migrate-*.sql.gz');
});

it('tidak menyimpan password database di process list', function () {
    $script = updateScriptContents();

    // Password hanya boleh lewat MYSQL_PWD, bukan argumen `-p$PASSWORD`
    expect($script)->not->toContain('-p"$DB_PASSWORD"')
        ->and($script)->not->toContain('-p$DB_PASSWORD')
        ->and($script)->not->toContain('-p"${DB_PASSWORD}"');
});

it('tidak memakai pola dead code $? setelah command substitution', function () {
    $script = updateScriptContents();

    expect($script)->not->toContain('MIGRATION_EXIT=$?')
        ->and($script)->not->toContain('SEEDER_EXIT=$?');

    // Status command harus dicek langsung di dalam kondisi `if !`
    expect($script)->toContain('if ! MIGRATION_OUTPUT=$(php artisan migrate --force --no-interaction 2>&1); then')
        ->and($script)->toContain('if ! SEEDER_OUTPUT=$(php artisan db:seed --class=SuperAdminSeeder --force --no-interaction 2>&1); then');
});

it('memperlakukan kegagalan frontend build sebagai fatal', function () {
    $script = updateScriptContents();

    expect($script)->toContain('if ! BUILD_OUTPUT=$(npm run build 2>&1); then')
        ->and($script)->toContain('error_exit "Frontend build GAGAL!')
        ->and($script)->not->toContain('npm run build 2>&1 | grep -v "npm warn config" || warn "Frontend build bermasalah."');
});

it('reload PHP-FPM untuk flush opcache', function () {
    $script = updateScriptContents();

    expect($script)->toContain('Step 17: Reload PHP-FPM')
        ->and($script)->toContain('systemctl reload')
        ->and($script)->toContain('PHP_FPM_RELOADED')
        ->and($script)->toContain('PHP_VERSION_SHORT');
});

it('memberi tahu bila perubahan lokal di-stash saat pull', function () {
    $script = updateScriptContents();

    expect($script)->toContain('STASH_CREATED')
        ->and($script)->toContain('git stash pop')
        ->and($script)->toContain('STASH_REF_BEFORE')
        ->and($script)->toContain('STASH_REF_AFTER');
});

it('mencegah git menunggu prompt kredensial', function () {
    expect(updateScriptContents())->toContain('export GIT_TERMINAL_PROMPT=0');
});

it('membersihkan karakter CR saat membaca nilai .env', function () {
    $script = updateScriptContents();

    expect($script)->toContain('env_value()')
        ->and($script)->toContain("tr -d '\\r'");
});

it('tidak pernah melewati backup ketika status migrasi tidak terbaca', function () {
    $script = updateScriptContents();

    expect($script)->toContain('if [ -z "$MIGRATION_STATUS" ]; then')
        ->and($script)->toContain('backup tetap dibuat untuk keamanan');
});

it('menerapkan hardening yang sama pada deploy.sh', function () {
    $script = deploymentScriptContents('deploy.sh');

    expect($script)->not->toContain('MIGRATION_EXIT=$?')
        ->and($script)->not->toContain('SEEDER_EXIT=$?')
        ->and($script)->toContain('if ! MIGRATION_OUTPUT=$(php artisan migrate --force --no-interaction 2>&1); then')
        ->and($script)->toContain('if ! SEEDER_OUTPUT=$(php artisan db:seed --class=SuperAdminSeeder --force --no-interaction 2>&1); then')
        ->and($script)->toContain('if ! BUILD_OUTPUT=$(npm run build 2>&1); then')
        ->and($script)->toContain('Frontend build GAGAL!')
        ->and($script)->toContain('Step 16: Reload PHP-FPM')
        ->and($script)->toContain('PHP_FPM_RELOADED');
});

it('mempertahankan langkah wajib deploy setelah hardening', function () {
    $script = updateScriptContents();

    foreach ([
        'composer install --no-dev',
        'php artisan migrate --force --no-interaction',
        'php artisan config:cache',
        'php artisan route:cache',
        'php artisan view:cache',
        'php artisan queue:restart',
        'php artisan storage:link --force',
    ] as $requiredStep) {
        expect($script)->toContain($requiredStep);
    }
});
