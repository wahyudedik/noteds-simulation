<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies a user that an administrator verified their e-mail address manually.
 *
 * Intentionally delivered through the `mail` channel only: the application uses
 * a custom `notifications` table schema and therefore cannot rely on Laravel's
 * `database` notification channel.
 */
class EmailVerifiedByAdminNotification extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public User $admin) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $whatsappNumber = config('app.whatsapp', '6281529211963');
        $recipientName = $notifiable->name ?? 'Pengguna NotEDs';

        return (new MailMessage)
            ->subject('Email Anda Telah Diverifikasi')
            ->greeting('Halo '.$recipientName.',')
            ->line('Email akun NotEDs Anda telah diverifikasi secara manual oleh tim admin.')
            ->line('Waktu verifikasi: '.now()->translatedFormat('d F Y, H:i').' WIB')
            ->line('Diverifikasi oleh: '.$this->admin->name)
            ->line('Jika Anda tidak merasa meminta verifikasi manual, hubungi Superadmin via WhatsApp https://wa.me/'.$whatsappNumber)
            ->action('Lihat Notifikasi', route('notifications.index'))
            ->salutation('Salam, Tim NotEDs');
    }
}
