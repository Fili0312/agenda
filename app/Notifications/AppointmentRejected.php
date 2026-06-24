<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Avvisa il paziente che la sua richiesta di prenotazione è stata rifiutata.
 */
class AppointmentRejected extends Notification
{
    use Queueable;

    public function __construct(private Appointment $appointment)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->appointment->loadMissing(['medicalService']);

        return (new MailMessage)
            ->subject('Prenotazione non confermata — ' . config('app.name'))
            ->greeting('Ciao ' . trim((string) ($notifiable->first_name ?? '')) . ',')
            ->line('Purtroppo la tua richiesta di prenotazione non è stata confermata.')
            ->line('Prestazione: ' . ($a->medicalService?->name ?? '—'))
            ->line('Data richiesta: ' . $a->appointment_date->format('d/m/Y') . ' alle ' . substr($a->start_time, 0, 5))
            ->line('Puoi scegliere un altro orario disponibile dall\'app.')
            ->salutation('— ' . config('app.name'));
    }
}
