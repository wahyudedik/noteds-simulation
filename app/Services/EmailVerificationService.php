<?php

namespace App\Services;

use App\Models\EmailVerificationLog;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\EmailVerifiedByAdminNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orchestrates manual e-mail verification and account status changes performed
 * by administrators.
 *
 * The verification + audit-log writes happen before any notification is
 * dispatched, and every notification step is isolated so an SMTP failure can
 * never roll back a successful administrative action.
 */
class EmailVerificationService
{
    /**
     * Manually verify a user's e-mail address and record the action.
     *
     * Steps, in order: mark as verified, dispatch the framework event, persist
     * the audit log, then (best effort) send the in-app and e-mail notices.
     *
     * @param  User  $user  The user whose e-mail is being verified.
     * @param  User  $admin  The administrator performing the action.
     * @param  string|null  $notes  Optional internal note stored in the audit log.
     */
    public function verifyManually(User $user, User $admin, ?string $notes = null): void
    {
        $user->markEmailAsVerified();

        event(new Verified($user));

        $this->log(
            user: $user,
            admin: $admin,
            action: EmailVerificationLog::ACTION_EMAIL_VERIFIED,
            notes: $notes,
        );

        $this->sendNotifications($user, $admin);
    }

    /**
     * Record an account activation/deactivation action in the audit trail.
     *
     * The account state itself must already be updated by the caller; this
     * method only persists the audit entry.
     *
     * @param  User  $user  The user whose account status changed.
     * @param  User  $admin  The administrator performing the action.
     * @param  string  $action  One of the {@see EmailVerificationLog} action constants.
     * @param  string|null  $notes  Optional internal note stored in the audit log.
     */
    public function logAccountStatusChange(User $user, User $admin, string $action, ?string $notes = null): void
    {
        $this->log(
            user: $user,
            admin: $admin,
            action: $action,
            notes: $notes,
        );
    }

    /**
     * Persist a single audit trail entry with request context.
     *
     * Request metadata is only collected outside of the console so that tests
     * and CLI invocations remain safe.
     *
     * @param  User  $user  The target user.
     * @param  User  $admin  The acting administrator.
     * @param  string  $action  The action identifier.
     * @param  string|null  $notes  Optional internal note.
     */
    protected function log(User $user, User $admin, string $action, ?string $notes = null): void
    {
        EmailVerificationLog::create([
            'user_id' => $user->id,
            'admin_id' => $admin->id,
            'action' => $action,
            'source' => 'admin_manual',
            'email' => $user->email,
            'notes' => $notes,
            'ip_address' => $this->requestValue('ip'),
            'user_agent' => $this->requestValue('user_agent'),
        ]);
    }

    /**
     * Send the in-app and e-mail notifications, isolating any failure.
     *
     * Both notifications are best effort: a failure is logged and swallowed so
     * the verification and audit log remain intact.
     *
     * @param  User  $user  The verified user.
     * @param  User  $admin  The administrator who verified the account.
     */
    protected function sendNotifications(User $user, User $admin): void
    {
        try {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'email_verified',
                'title' => 'Email Anda Telah Diverifikasi',
                'body' => 'Email akun NotEDs Anda telah diverifikasi oleh admin. Jika ini bukan tindakan yang Anda harapkan, hubungi Superadmin.',
                'data' => [
                    'url' => route('notifications.index'),
                    'verified_by' => $admin->id,
                ],
            ]);

            $user->notify(new EmailVerifiedByAdminNotification($admin));
        } catch (Throwable $e) {
            Log::warning('email_verification.notification_failed', [
                'user_id' => $user->id,
                'admin_id' => $admin->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Safely read a value from the current HTTP request.
     *
     * @param  string  $key  Either `ip` or `user_agent`.
     */
    protected function requestValue(string $key): ?string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        $request = request();

        $value = match ($key) {
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            default => null,
        };

        if ($value === null) {
            return null;
        }

        return $key === 'user_agent' ? mb_substr($value, 0, 1000) : $value;
    }
}
