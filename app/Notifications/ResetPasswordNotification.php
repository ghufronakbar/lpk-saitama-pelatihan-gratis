<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email tautan atur ulang kata sandi, dalam bahasa Indonesia.
 * Dikirim langsung (tanpa antrean), karena hosting tidak menjalankan queue worker.
 */
class ResetPasswordNotification extends ResetPassword
{
    /**
     * @param  User  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $whatsapp = (string) config('lpk.whatsapp');

        return (new MailMessage)
            ->subject('Atur ulang kata sandi akunmu')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akunmu di '.config('app.name').'. Klik tombol di bawah ini untuk membuat kata sandi baru.')
            ->action('Buat kata sandi baru', $this->resetUrl($notifiable))
            ->line('Tautan ini berlaku '.config('auth.passwords.users.expire').' menit dan hanya bisa dipakai satu kali.')
            ->line('Jika kamu tidak meminta ini, abaikan saja email ini. Kata sandimu tidak berubah.')
            ->line('Butuh bantuan? Hubungi admin lewat WhatsApp di ['.PhoneNumber::format($whatsapp).']('.PhoneNumber::whatsAppUrl($whatsapp).').')
            ->salutation('Salam, Tim '.config('lpk.name'));
    }

    /**
     * Alamatnya selalu dari APP_URL, bukan dari header Host milik request. Dengan begitu
     * tautan berisi token tidak bisa dibelokkan ke domain lain (password reset poisoning).
     *
     * @param  User  $notifiable
     */
    protected function resetUrl($notifiable): string
    {
        return rtrim((string) config('app.url'), '/').route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);
    }
}
