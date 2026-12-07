<?php

use App\Models\EmailVerificationLog;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\EmailVerifiedByAdminNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;

uses(RefreshDatabase::class);

/**
 * Build an admin actor for verification flows.
 */
function auditAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

it('creates an in-app notification when an admin verifies an email', function () {
    NotificationFacade::fake();

    $admin = auditAdmin();
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('success');

    $record = Notification::where('user_id', $user->id)
        ->where('type', 'email_verified')
        ->first();

    expect($record)->not->toBeNull();
    expect($record->title)->toBe('Email Anda Telah Diverifikasi');
    expect($record->data['url'] ?? null)->not->toBeEmpty();
    expect($record->data['verified_by'] ?? null)->toBe($admin->id);
});

it('sends the EmailVerifiedByAdminNotification through the mail channel only', function () {
    NotificationFacade::fake();

    $admin = auditAdmin();
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('success');

    NotificationFacade::assertSentTo($user, EmailVerifiedByAdminNotification::class);

    $channels = (new EmailVerifiedByAdminNotification($admin))->via($user);

    expect($channels)->toBe(['mail']);
});

it('renders the verification mail with subject, admin name and WhatsApp support number', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Penjamin']);
    $user = User::factory()->create(['role' => 'user', 'name' => 'Budi Pelajar']);

    $message = (new EmailVerifiedByAdminNotification($admin))->toMail($user);

    expect($message->subject)->toBe('Email Anda Telah Diverifikasi');

    $rendered = (string) $message->render();

    expect($rendered)
        ->toContain('Admin Penjamin')
        ->toContain('Budi Pelajar')
        ->toContain(config('app.whatsapp', '6281529211963'))
        ->toContain('Salam, Tim NotEDs');

    expect(implode(' ', $message->introLines))
        ->toContain('diverifikasi secara manual')
        ->toContain('Admin Penjamin');
});

it('writes an audit log entry with request metadata when verifying manually', function () {
    NotificationFacade::fake();

    $admin = auditAdmin();
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('success');

    $log = EmailVerificationLog::where('user_id', $user->id)->first();

    expect($log)->not->toBeNull();
    expect($log->action)->toBe(EmailVerificationLog::ACTION_EMAIL_VERIFIED);
    expect($log->source)->toBe('admin_manual');
    expect($log->admin_id)->toBe($admin->id);
    expect($log->email)->toBe($user->email);
    expect($log->ip_address)->not->toBeEmpty();
    expect($log->ip_address)->toBe('127.0.0.1');
});

it('is idempotent and does not duplicate notifications or logs on repeated verification', function () {
    NotificationFacade::fake();

    $admin = auditAdmin();
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $this->actingAs($admin)->post(route('admin.users.verify-email', $user));
    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('error', 'Email pengguna sudah terverifikasi.');

    expect(Notification::where('user_id', $user->id)->where('type', 'email_verified')->count())->toBe(1);
    expect(EmailVerificationLog::where('user_id', $user->id)->count())->toBe(1);

    NotificationFacade::assertSentToTimes($user, EmailVerifiedByAdminNotification::class, 1);
});

it('records account deactivation and activation in the audit log', function () {
    $admin = auditAdmin();
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->patch(route('admin.users.deactivate', $user))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->patch(route('admin.users.activate', $user))
        ->assertSessionHas('success');

    $actions = EmailVerificationLog::where('user_id', $user->id)
        ->orderBy('id')
        ->pluck('action')
        ->all();

    expect($actions)->toBe([
        EmailVerificationLog::ACTION_ACCOUNT_DEACTIVATED,
        EmailVerificationLog::ACTION_ACCOUNT_ACTIVATED,
    ]);

    expect(EmailVerificationLog::where('user_id', $user->id)->pluck('admin_id')->unique()->all())
        ->toBe([$admin->id]);
});

it('keeps the verification and audit log when the notification layer throws', function () {
    $admin = auditAdmin();
    $user = User::factory()->unverified()->create(['role' => 'user']);

    $fake = new class implements Dispatcher
    {
        public function send($notifiables, $notification): void
        {
            if ($notification instanceof EmailVerifiedByAdminNotification) {
                throw new RuntimeException('SMTP down');
            }
        }

        public function sendNow($notifiables, $notification, ?array $channels = null): void
        {
            throw new RuntimeException('SMTP down');
        }
    };

    $this->app->instance(Dispatcher::class, $fake);

    $this->actingAs($admin)
        ->post(route('admin.users.verify-email', $user))
        ->assertSessionHas('success', 'Email pengguna berhasil diverifikasi secara manual.');

    $user->refresh();

    expect($user->hasVerifiedEmail())->toBeTrue();
    expect(EmailVerificationLog::where('user_id', $user->id)
        ->where('action', EmailVerificationLog::ACTION_EMAIL_VERIFIED)
        ->count())->toBe(1);
});

it('shows the audit trail history on the admin user detail page', function () {
    $admin = auditAdmin();
    $user = User::factory()->unverified()->create(['role' => 'user']);

    EmailVerificationLog::create([
        'user_id' => $user->id,
        'admin_id' => $admin->id,
        'action' => EmailVerificationLog::ACTION_EMAIL_VERIFIED,
        'source' => 'admin_manual',
        'email' => $user->email,
        'notes' => 'Catatan audit penanda',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertSee('Riwayat Verifikasi')
        ->assertSee('Email Diverifikasi')
        ->assertSee('Catatan audit penanda')
        ->assertSee($admin->name);
});

it('shows an empty state when the user has no audit history', function () {
    $admin = auditAdmin();
    $user = User::factory()->create(['role' => 'user']);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertSee('Belum ada riwayat');
});
