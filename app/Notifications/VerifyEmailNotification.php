<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email verification notification with WhatsApp support information.
 *
 * Extends the framework notification so the signed verification URL logic
 * (via {@see VerifyEmail::verificationUrl()}) is preserved, while adding a
 * help line for manual verification.
 */
class VerifyEmailNotification extends VerifyEmail
{
    /**
     * Build the verification mail message for the given URL.
     *
     * @param  string  $url
     * @return MailMessage
     */
    protected function buildMailMessage($url)
    {
        $whatsappNumber = config('app.whatsapp', '6281529211963');

        return (new MailMessage)
            ->subject('Verifikasi Alamat Email Anda')
            ->line('Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda.')
            ->action('Verifikasi Email', $url)
            ->line('Butuh bantuan verifikasi manual? Hubungi Superadmin via WhatsApp di https://wa.me/'.$whatsappNumber)
            ->line('Jika Anda tidak membuat akun, tidak ada tindakan lebih lanjut yang diperlukan.');
    }
}
