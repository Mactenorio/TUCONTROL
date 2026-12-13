<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetAccountPassword extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Restablece tu contraseña de TUCONTROL')
            ->greeting('Hola')
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->action('Elegir una contraseña nueva', $url)
            ->line('El enlace caduca en '.config('auth.passwords.users.expire').' minutos y se puede usar una sola vez.')
            ->line('Si tú no solicitaste el cambio, puedes ignorar este mensaje.')
            ->salutation('Equipo TUCONTROL');
    }
}
