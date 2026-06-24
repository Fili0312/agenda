<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email di invito a un paziente: contiene il link per attivare l'account
 * nell'app (la landing reindirizza/istruisce ad aprire l'app, dove il paziente
 * imposta la password).
 */
class PatientInvitation extends Notification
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
        $url = url(route('invitation.app', ['token' => $this->token], false));

        return (new MailMessage)
            ->subject('Attiva la tua agenda con ' . config('app.name'))
            ->greeting('Ciao ' . trim((string) ($notifiable->first_name ?? '')) . ',')
            ->line('Il tuo medico ti ha invitato a usare l\'app ' . config('app.name') . ' per prenotare le visite e gestire i tuoi appuntamenti.')
            ->line('Apri il link qui sotto dal tuo telefono per attivare l\'account e scegliere la password.')
            ->action('Attiva il mio account', $url)
            ->line('Il link è valido per 72 ore e può essere usato una sola volta.')
            ->line('Se non ti aspettavi questo invito, puoi ignorare questa email.')
            ->salutation('— ' . config('app.name'));
    }
}
