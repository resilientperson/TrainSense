<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordIdNotification extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        $minutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi · TrainSense')
            ->greeting('Halo!')
            ->line('Kamu menerima email ini karena ada permintaan untuk mengatur ulang kata sandi akun TrainSense milikmu.')
            ->action('Atur Ulang Kata Sandi', $url)
            ->line("Tautan ini hanya berlaku selama {$minutes} menit.")
            ->line('Jika kamu tidak merasa meminta pengaturan ulang kata sandi, abaikan email ini.')
            ->salutation('Salam, Tim TrainSense');
    }
}
