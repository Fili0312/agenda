<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Avvisa l'utente che la password del suo account è stata cambiata.
 * Misura di sicurezza: se non è stato lui, può accorgersene subito.
 */
class PasswordChanged extends Notification
{
    use Queueable;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('La tua password è stata modificata — ' . config('app.name'))
            ->greeting('Ciao,')
            ->line('Ti confermiamo che la password del tuo account è stata appena modificata.')
            ->line('Se sei stato tu, va tutto bene e non devi fare nulla.')
            ->line('Se NON sei stato tu, reimposta subito la password e contatta l\'assistenza.')
            ->salutation('— ' . config('app.name'));
    }
}
