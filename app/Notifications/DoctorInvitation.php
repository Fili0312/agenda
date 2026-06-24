<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email di invito a un medico: contiene il link monouso per completare la
 * registrazione (impostazione della password).
 */
class DoctorInvitation extends Notification
{
    use Queueable;

    public function __construct(private string $token)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('invitation.accept', ['token' => $this->token], false));

        return (new MailMessage)
            ->subject('Sei stato invitato su ' . config('app.name'))
            ->greeting('Ciao ' . ($notifiable->name ?? '') . ',')
            ->line('Sei stato invitato a usare ' . config('app.name') . ' per gestire la tua agenda.')
            ->line('Clicca qui sotto per impostare la password e attivare il tuo account.')
            ->action('Completa la registrazione', $url)
            ->line('Il link è valido per 72 ore e può essere usato una sola volta.')
            ->line('Se non ti aspettavi questo invito, puoi ignorare questa email.')
            ->salutation('— ' . config('app.name'));
    }
}
