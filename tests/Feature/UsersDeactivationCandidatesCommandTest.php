<?php

use App\Models\EmailVerificationLog;
use App\Models\Simulation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Create an active, never-verified user that owns one simulation.
 *
 * Owning a simulation counts as exactly one piece of activity evidence, which
 * keeps the assertions independent from other evidence sources.
 */
function unverifiedUserWithOneEvidence(array $attributes = []): User
{
    $user = User::factory()->unverified()->create($attributes);

    Simulation::factory()->create(['user_id' => $user->id]);

    return $user;
}

it('detects a candidate in dry-run mode without mutating the account', function () {
    $user = unverifiedUserWithOneEvidence();

    $this->artisan('users:deactivation-candidates')
        ->expectsOutputToContain('DRY-RUN')
        ->assertSuccessful();

    // A dry run must point the operator to the flag that applies the change.
    $this->artisan('users:deactivation-candidates')
        ->expectsOutputToContain('untuk menerapkan')
        ->assertSuccessful();

    $user->refresh();

    expect($user->is_active)->toBeTrue();
    expect($user->deactivated_at)->toBeNull();
    expect($user->email_verified_at)->toBeNull();
});

it('ignores unverified users without any activity evidence', function () {
    $user = User::factory()->unverified()->create();

    $this->artisan('users:deactivation-candidates')
        ->expectsOutputToContain('Tidak ada kandidat')
        ->assertSuccessful();

    $user->refresh();

    expect($user->is_active)->toBeTrue();
});

it('ignores verified users', function () {
    $user = User::factory()->create();
    Simulation::factory()->create(['user_id' => $user->id]);

    $this->artisan('users:deactivation-candidates')
        ->expectsOutputToContain('Tidak ada kandidat')
        ->assertSuccessful();

    expect($user->refresh()->is_active)->toBeTrue();
});

it('ignores accounts that are already inactive', function () {
    $user = unverifiedUserWithOneEvidence([
        'is_active' => false,
        'deactivated_at' => now()->subDay(),
    ]);

    $this->artisan('users:deactivation-candidates')
        ->expectsOutputToContain('Tidak ada kandidat')
        ->assertSuccessful();

    expect($user->refresh()->is_active)->toBeFalse();
});

it('applies the minimum evidence threshold', function () {
    $singleEvidence = unverifiedUserWithOneEvidence();
    $doubleEvidence = unverifiedUserWithOneEvidence(['google_id' => 'google-123']);

    $this->artisan('users:deactivation-candidates', ['--min-evidence' => 2])
        ->assertSuccessful();

    expect($singleEvidence->refresh()->is_active)->toBeTrue();
    expect($doubleEvidence->refresh()->is_active)->toBeTrue();
});

it('deactivates only candidates when applying and preserves email_verified_at', function () {
    $candidate = unverifiedUserWithOneEvidence();
    $verified = User::factory()->create();
    Simulation::factory()->create(['user_id' => $verified->id]);

    $this->artisan('users:deactivation-candidates', ['--apply' => true])
        ->expectsOutputToContain('dinonaktifkan')
        ->assertSuccessful();

    $candidate->refresh();
    $verified->refresh();

    expect($candidate->is_active)->toBeFalse();
    expect($candidate->deactivated_at)->not->toBeNull();
    expect($candidate->email_verified_at)->toBeNull();

    expect($verified->is_active)->toBeTrue();
    expect($verified->deactivated_at)->toBeNull();
});

it('writes an account_deactivated audit entry for every applied candidate', function () {
    $candidate = unverifiedUserWithOneEvidence();

    $this->artisan('users:deactivation-candidates', ['--apply' => true])
        ->assertSuccessful();

    $logs = EmailVerificationLog::where('user_id', $candidate->id)->get();

    expect($logs)->toHaveCount(1);
    expect($logs->first()->action)->toBe(EmailVerificationLog::ACTION_ACCOUNT_DEACTIVATED);
    expect($logs->first()->admin_id)->toBeNull();
    expect($logs->first()->source)->toBe('cli_candidate_scan');
});

it('respects the limit option', function () {
    $first = unverifiedUserWithOneEvidence();
    $second = unverifiedUserWithOneEvidence();

    $this->artisan('users:deactivation-candidates', ['--limit' => 1, '--apply' => true])
        ->expectsOutputToContain('Output dipotong')
        ->assertSuccessful();

    $activeCount = User::whereIn('id', [$first->id, $second->id])
        ->where('is_active', true)
        ->count();

    $inactiveCount = User::whereIn('id', [$first->id, $second->id])
        ->where('is_active', false)
        ->count();

    expect($inactiveCount)->toBe(1);
    expect($activeCount)->toBe(1);
});

it('filters candidates by role', function () {
    $creator = unverifiedUserWithOneEvidence(['role' => 'creator']);
    $regular = unverifiedUserWithOneEvidence(['role' => 'user']);

    $this->artisan('users:deactivation-candidates', ['--role' => 'creator', '--apply' => true])
        ->assertSuccessful();

    expect($creator->refresh()->is_active)->toBeFalse();
    expect($regular->refresh()->is_active)->toBeTrue();
});

it('outputs valid json when requested', function () {
    unverifiedUserWithOneEvidence();

    $this->artisan('users:deactivation-candidates', ['--json' => true])
        ->expectsOutputToContain('"candidates"')
        ->assertSuccessful();
});

it('fails when the limit is not a positive integer', function () {
    $this->artisan('users:deactivation-candidates', ['--limit' => 0])
        ->expectsOutputToContain('--limit')
        ->assertFailed();
});
