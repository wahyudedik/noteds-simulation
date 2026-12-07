<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('allows admin to manually verify an unverified user email', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $response = $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user));

    $response->assertRedirect(route('admin.users.show', $user));
    $response->assertSessionHas('success', 'Email pengguna berhasil diverifikasi secara manual.');

    $user->refresh();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->hasVerifiedEmail())->toBeTrue();
});

it('dispatches the Verified event when verifying an email', function () {
    Event::fake([Verified::class]);

    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('success');

    Event::assertDispatched(Verified::class, fn (Verified $event) => $event->user->id === $user->id);
});

it('is idempotent and does not overwrite an already verified email', function () {
    $originalVerifiedAt = now()->subDays(5)->startOfSecond();

    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create([
        'role' => 'user',
        'email_verified_at' => $originalVerifiedAt,
    ]);

    $response = $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user));

    $response->assertRedirect();
    $response->assertSessionHas('error', 'Email pengguna sudah terverifikasi.');

    $user->refresh();
    expect($user->email_verified_at->equalTo($originalVerifiedAt))->toBeTrue();
});

it('does not allow an admin to verify their own email', function () {
    $admin = User::factory()->unverified()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $admin));

    $response->assertRedirect();
    $response->assertSessionHas('error', 'Anda tidak dapat memverifikasi email akun sendiri.');

    $admin->refresh();
    expect($admin->email_verified_at)->toBeNull();
});

it('rejects verification when the user has no email address', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->unverified()->create(['role' => 'user', 'email' => '']);

    $response = $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user));

    $response->assertRedirect();
    $response->assertSessionHas('error', 'Pengguna ini tidak memiliki alamat email yang dapat diverifikasi.');

    $user->refresh();
    expect($user->email_verified_at)->toBeNull();
});

it('does not touch creator verification fields when verifying email', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $creator = User::factory()->unverified()->create([
        'role' => 'creator',
        'verified_at' => now(),
        'verification_notes' => 'Catatan lama',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $creator))
        ->assertSessionHas('success');

    $creator->refresh();
    expect($creator->email_verified_at)->not->toBeNull();
    expect($creator->verified_at)->not->toBeNull();
    expect($creator->verification_notes)->toBe('Catatan lama');
});

it('redirects guests to login', function () {
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->post(route('admin.users.verify-email', $user))->assertRedirect('/login');
});

it('forbids users with the user role', function () {
    $user = User::factory()->create(['role' => 'user']);
    $target = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($user)
        ->post(route('admin.users.verify-email', $target))
        ->assertForbidden();

    $target->refresh();
    expect($target->email_verified_at)->toBeNull();
});

it('forbids creators from verifying emails', function () {
    $creator = User::factory()->create(['role' => 'creator']);
    $target = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($creator)
        ->post(route('admin.users.verify-email', $target))
        ->assertForbidden();

    $target->refresh();
    expect($target->email_verified_at)->toBeNull();
});

it('shows the verify email button on the admin user detail page for unverified users', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertSee('Status Email')
        ->assertSee('Verifikasi Email Sekarang')
        ->assertSee(route('admin.users.verify-email', $user));
});

it('hides the verify email button on the admin user detail page for verified users', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $user = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertSee('Status Email')
        ->assertDontSee('Verifikasi Email Sekarang');
});

it('does not reactivate a deactivated account when verifying its email', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $deactivatedAt = now()->subDays(3)->startOfSecond();

    $user = User::factory()->unverified()->create([
        'role' => 'user',
        'is_active' => false,
        'deactivated_at' => $deactivatedAt,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('success');

    $user->refresh();

    expect($user->email_verified_at)->not->toBeNull();
    expect($user->is_active)->toBeFalse();
    expect($user->deactivated_at?->equalTo($deactivatedAt))->toBeTrue();
});
