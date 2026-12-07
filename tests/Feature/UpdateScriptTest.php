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

it('memilih PHP-FPM berdasarkan versi PHP aplikasi, bukan init script pertama', function () {
    $script = updateScriptContents();

    // Versi kompak (8.4 -> 84) harus dipakai untuk menyusun nama init script aaPanel
    expect($script)->toContain('PHP_VERSION_COMPACT')
        ->and($script)->toContain('PHP_VERSION_COMPACT=$(printf \'%s\' "$PHP_VERSION_SHORT" | tr -d \'.\')')
        ->and($script)->toContain('FPM_INIT_SCRIPT="/etc/init.d/php-fpm-${PHP_VERSION_COMPACT}"');

    // Urutan wajib: init script versi-spesifik dipakai SEBELUM loop generik
    // `php-fpm-*` (loop generik hanya boleh sebagai last resort).
    $versionSpecificPosition = strpos($script, 'PHP_VERSION_COMPACT');
    $genericLoopPosition = strpos($script, '/etc/init.d/php-fpm-*');

    expect($versionSpecificPosition)->not->toBeFalse()
        ->and($genericLoopPosition)->not->toBeFalse()
        ->and($versionSpecificPosition)->toBeLessThan($genericLoopPosition);

    // Harus ada peringatan eksplisit saat terpaksa memakai init script generik
    expect($script)->toContain('sebagai last resort')
        ->and($script)->toContain('versinya mungkin TIDAK cocok dengan PHP aplikasi');
});

it('melaporkan service PHP-FPM yang dipakai beserta verifikasi versinya', function () {
    $script = updateScriptContents();

    // Nama service yang berhasil disimpan agar bisa dilaporkan di log deploy
    expect($script)->toContain('PHP_FPM_SERVICE="php-fpm-${PHP_VERSION_COMPACT}"')
        ->and($script)->toContain('PHP_FPM_SERVICE="$FPM_UNIT"');

    // Pesan success wajib menyebut service + versi PHP aplikasi
    expect($script)->toContain('PHP-FPM reloaded via ${PHP_FPM_SERVICE} (PHP ${PHP_VERSION_SHORT})');

    // Peringatan bila service yang di-reload beda versi dengan PHP aplikasi
    expect($script)->toContain('tidak sesuai versi PHP aplikasi')
        ->and($script)->toContain('Jalankan manual:');
});

it('menerapkan pemilihan PHP-FPM version-aware yang sama pada deploy.sh', function () {
    $script = deploymentScriptContents('deploy.sh');

    expect($script)->toContain('PHP_VERSION_COMPACT')
        ->and($script)->toContain('FPM_INIT_SCRIPT="/etc/init.d/php-fpm-${PHP_VERSION_COMPACT}"')
        ->and($script)->toContain('PHP_FPM_SERVICE')
        ->and($script)->toContain('tidak sesuai versi PHP aplikasi')
        ->and($script)->toContain('sebagai last resort');

    // deploy.sh juga tidak boleh memakai loop generik sebelum versi spesifik
    $versionSpecificPosition = strpos($script, 'PHP_VERSION_COMPACT');
    $genericLoopPosition = strpos($script, '/etc/init.d/php-fpm-*');

    expect($versionSpecificPosition)->not->toBeFalse()
        ->and($genericLoopPosition)->not->toBeFalse()
        ->and($versionSpecificPosition)->toBeLessThan($genericLoopPosition);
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

it('mengabaikan perubahan mode file agar git stash tidak menumpuk', function () {
    $script = updateScriptContents();

    // chmod -R 775 storage membuat .gitignore yang di-track terlihat dirty,
    // sehingga setiap deploy membuat stash baru. core.fileMode=false mencegahnya.
    expect($script)->toContain('git config core.fileMode false');

    $fileModePosition = strpos($script, 'git config core.fileMode false');
    $diffPosition = strpos($script, 'git diff --quiet');

    // Efeknya harus sudah aktif di run yang sama, sebelum pengecekan diff
    expect($fileModePosition)->not->toBeFalse()
        ->and($diffPosition)->not->toBeFalse()
        ->and($fileModePosition)->toBeLessThan($diffPosition);
});

it('mengabaikan perubahan mode file pada deploy.sh', function () {
    expect(deploymentScriptContents('deploy.sh'))->toContain('git config core.fileMode false');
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
