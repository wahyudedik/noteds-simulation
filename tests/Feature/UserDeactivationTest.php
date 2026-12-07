<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deactivates a user account without touching email verification', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);

    $originalVerifiedAt = $user->email_verified_at;

    $response = $this->actingAs($admin)
        ->patch(route('admin.users.deactivate', $user));

    $response->assertRedirect(route('admin.users.show', $user));
    $response->assertSessionHas('success', "Akun pengguna {$user->name} berhasil dinonaktifkan.");

    $user->refresh();

    expect($user->is_active)->toBeFalse();
    expect($user->isActive())->toBeFalse();
    expect($user->deactivated_at)->not->toBeNull();
    expect($user->email_verified_at?->equalTo($originalVerifiedAt))->toBeTrue();
    expect($user->hasVerifiedEmail())->toBeTrue();
});

it('prevents a deactivated user from logging in', function () {
    $user = User::factory()->create([
        'role' => 'user',
        'is_active' => false,
        'deactivated_at' => now(),
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();

    expect(session('errors')->first('email'))->toContain('Akun Anda telah dinonaktifkan');
});

it('allows an admin to reactivate a deactivated account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create([
        'role' => 'user',
        'is_active' => false,
        'deactivated_at' => now()->subDay(),
    ]);

    $response = $this->actingAs($admin)
        ->patch(route('admin.users.activate', $user));

    $response->assertRedirect(route('admin.users.show', $user));
    $response->assertSessionHas('success', "Akun pengguna {$user->name} berhasil diaktifkan kembali.");

    $user->refresh();

    expect($user->is_active)->toBeTrue();
    expect($user->isActive())->toBeTrue();
    expect($user->deactivated_at)->toBeNull();
});

it('does not allow an admin to deactivate their own account', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->patch(route('admin.users.deactivate', $admin));

    $response->assertRedirect();
    $response->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun sendiri.');

    $admin->refresh();

    expect($admin->is_active)->toBeTrue();
    expect($admin->deactivated_at)->toBeNull();
});

it('is idempotent when deactivating the same account twice', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($admin)->patch(route('admin.users.deactivate', $user));
    $user->refresh();
    $firstDeactivatedAt = $user->deactivated_at;

    $second = $this->actingAs($admin)->patch(route('admin.users.deactivate', $user));

    $second->assertSessionHas('error', "Akun pengguna {$user->name} sudah dalam keadaan nonaktif.");

    $user->refresh();

    expect($user->is_active)->toBeFalse();
    expect($user->deactivated_at?->equalTo($firstDeactivatedAt))->toBeTrue();
});

it('is idempotent when activating an already active account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user']);

    $response = $this->actingAs($admin)->patch(route('admin.users.activate', $user));

    $response->assertSessionHas('error', "Akun pengguna {$user->name} sudah dalam keadaan aktif.");

    $user->refresh();

    expect($user->is_active)->toBeTrue();
    expect($user->deactivated_at)->toBeNull();
});

it('redirects guests to login for both account status routes', function () {
    $user = User::factory()->create(['role' => 'user']);

    $this->patch(route('admin.users.deactivate', $user))->assertRedirect('/login');
    $this->patch(route('admin.users.activate', $user))->assertRedirect('/login');
});

it('forbids users with the user role from changing account status', function () {
    $actor = User::factory()->create(['role' => 'user']);
    $target = User::factory()->create(['role' => 'user']);

    $this->actingAs($actor)
        ->patch(route('admin.users.deactivate', $target))
        ->assertForbidden();

    $this->actingAs($actor)
        ->patch(route('admin.users.activate', $target))
        ->assertForbidden();

    $target->refresh();

    expect($target->is_active)->toBeTrue();
    expect($target->deactivated_at)->toBeNull();
});

it('filters the user index by inactive status', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $inactiveMarker = 'Zeta Nonaktif Penanda';
    $activeMarker = 'Omega Aktif Penanda';

    $inactive = User::factory()->create([
        'role' => 'user',
        'name' => $inactiveMarker,
        'is_active' => false,
        'deactivated_at' => now(),
    ]);

    $active = User::factory()->create([
        'role' => 'user',
        'name' => $activeMarker,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertSee($inactiveMarker)
        ->assertDontSee($activeMarker);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee($activeMarker)
        ->assertDontSee($inactiveMarker);
});

it('shows the reactivate button only for deactivated users', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $inactive = User::factory()->create([
        'role' => 'user',
        'is_active' => false,
        'deactivated_at' => now(),
    ]);

    $active = User::factory()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $inactive))
        ->assertOk()
        ->assertSee('Status Akun')
        ->assertSee('Aktifkan Kembali')
        ->assertSee(route('admin.users.activate', $inactive))
        ->assertDontSee(route('admin.users.deactivate', $inactive));

    $this->actingAs($admin)
        ->get(route('admin.users.show', $active))
        ->assertOk()
        ->assertSee('Status Akun')
        ->assertSee('Nonaktifkan Akun')
        ->assertSee(route('admin.users.deactivate', $active))
        ->assertDontSee('Aktifkan Kembali');
});
