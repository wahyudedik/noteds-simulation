<?php

use App\Models\EmailVerificationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Create an audit trail entry for the given target user.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeAdminVerificationIndexLog(User $user, array $attributes = []): EmailVerificationLog
{
    return EmailVerificationLog::create(array_merge([
        'user_id' => $user->id,
        'action' => EmailVerificationLog::ACTION_EMAIL_VERIFIED,
        'source' => 'admin_manual',
        'email' => $user->email,
    ], $attributes));
}

it('allows admin and superadmin to view the verification log index', function (string $role) {
    $actor = User::factory()->create(['role' => $role]);
    $target = User::factory()->create(['role' => 'user']);

    makeAdminVerificationIndexLog($target, [
        'admin_id' => $actor->id,
        'notes' => 'Diverifikasi lewat panel admin.',
    ]);

    $this->actingAs($actor)
        ->get(route('admin.verification-logs.index'))
        ->assertOk()
        ->assertSee('Riwayat Verifikasi')
        ->assertSee($target->name)
        ->assertSee('Email Diverifikasi');
})->with(['admin', 'superadmin']);

it('redirects guests to the login page', function () {
    $this->get(route('admin.verification-logs.index'))
        ->assertRedirect(route('login'));
});

it('forbids regular users and creators from accessing the index', function (string $role) {
    $actor = User::factory()->create(['role' => $role]);

    $this->actingAs($actor)
        ->get(route('admin.verification-logs.index'))
        ->assertForbidden();
})->with(['user', 'creator']);

it('filters logs by action', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create(['role' => 'user']);

    makeAdminVerificationIndexLog($target, [
        'action' => EmailVerificationLog::ACTION_EMAIL_VERIFIED,
        'notes' => 'catatan-verified',
    ]);
    makeAdminVerificationIndexLog($target, [
        'action' => EmailVerificationLog::ACTION_EMAIL_REVOKED,
        'notes' => 'catatan-revoked',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.verification-logs.index', ['action' => EmailVerificationLog::ACTION_EMAIL_VERIFIED]))
        ->assertOk()
        ->assertSee('catatan-verified')
        ->assertDontSee('catatan-revoked');
});

it('finds logs by email snapshot and by user name', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create([
        'role' => 'user',
        'name' => 'Budi Santoso',
        'email' => 'budi.santoso@example.test',
    ]);
    $other = User::factory()->create(['role' => 'user']);

    makeAdminVerificationIndexLog($target, ['notes' => 'catatan-budi']);
    makeAdminVerificationIndexLog($other, ['notes' => 'catatan-lain']);

    $this->actingAs($admin)
        ->get(route('admin.verification-logs.index', ['q' => 'budi.santoso@example.test']))
        ->assertOk()
        ->assertSee('catatan-budi')
        ->assertDontSee('catatan-lain');

    $this->actingAs($admin)
        ->get(route('admin.verification-logs.index', ['q' => 'Budi Santoso']))
        ->assertOk()
        ->assertSee('catatan-budi')
        ->assertDontSee('catatan-lain');
});

it('filters logs by acting admin', function () {
    $actingAdmin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create(['role' => 'user']);

    makeAdminVerificationIndexLog($target, [
        'admin_id' => $actingAdmin->id,
        'notes' => 'catatan-oleh-target-admin',
    ]);
    makeAdminVerificationIndexLog($target, [
        'admin_id' => $otherAdmin->id,
        'notes' => 'catatan-oleh-admin-lain',
    ]);

    $this->actingAs($actingAdmin)
        ->get(route('admin.verification-logs.index', ['admin_id' => $actingAdmin->id]))
        ->assertOk()
        ->assertSee('catatan-oleh-target-admin')
        ->assertDontSee('catatan-oleh-admin-lain');
});

it('filters logs by date range', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create(['role' => 'user']);

    $oldLog = makeAdminVerificationIndexLog($target, ['notes' => 'catatan-lama']);
    $oldLog->forceFill(['created_at' => now()->subDays(10)])->save();

    $recentLog = makeAdminVerificationIndexLog($target, ['notes' => 'catatan-baru']);
    $recentLog->forceFill(['created_at' => now()->subDay()])->save();

    $this->actingAs($admin)
        ->get(route('admin.verification-logs.index', [
            'from' => now()->subDays(3)->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('catatan-baru')
        ->assertDontSee('catatan-lama');
});

it('does not fail when the filter input is invalid', function () {
    $this->withoutExceptionHandling();

    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create(['role' => 'user']);

    makeAdminVerificationIndexLog($target);

    $this->actingAs($admin)
        ->get(route('admin.verification-logs.index', [
            'action' => 'ngawur',
            'source' => 'ngawur',
            'admin_id' => 'bukan-angka',
            'from' => 'bukan-tanggal',
            'to' => 'bukan-tanggal',
        ]))
        ->assertOk();
});

it('links to the filtered index from the admin user detail page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $target = User::factory()->create([
        'role' => 'user',
        'email' => 'detail.user@example.test',
    ]);

    makeAdminVerificationIndexLog($target);

    $expectedUrl = route('admin.verification-logs.index', ['q' => $target->email]);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $target))
        ->assertOk()
        ->assertSee('Lihat semua riwayat')
        ->assertSee($expectedUrl, false)
        ->assertSee('detail.user@example.test');
});
