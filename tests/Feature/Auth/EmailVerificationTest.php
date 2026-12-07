<?php

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email verification screen shows whatsapp support number from config', function () {
    config()->set('app.whatsapp', '628999888777');

    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
    $response->assertSee('wa.me/628999888777', false);
    $response->assertSee('Verifikasi Email');
    $response->assertSee('Hubungi Superadmin via');
});

test('email verification screen prefills whatsapp message with user email', function () {
    config()->set('app.whatsapp', '628999888777');

    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
    $response->assertSee(rawurlencode('Halo Superadmin NotEDs, saya butuh bantuan verifikasi email akun saya'), false);
    $response->assertSee(rawurlencode($user->email), false);
});

test('guest layout uses verify email document title', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertSee('<title>'.config('app.name', 'Noteds').' - Verifikasi Email</title>', false);
});

test('resending verification email uses custom notification', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->post('/email/verification-notification');

    $response->assertSessionHas('status', 'verification-link-sent');
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

test('custom verification notification mail includes whatsapp support info', function () {
    config()->set('app.whatsapp', '628999888777');

    $user = User::factory()->unverified()->create();

    $mail = (new VerifyEmailNotification)->toMail($user);

    $lines = implode("\n", array_merge($mail->introLines, $mail->outroLines));

    expect($lines)->toContain('https://wa.me/628999888777');
    expect($mail->actionUrl)->toContain('/verify-email/');
    expect($mail->actionUrl)->toContain('signature=');
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
