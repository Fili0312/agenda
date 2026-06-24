<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Avvisa il paziente che la sua richiesta di prenotazione è stata confermata.
 */
class AppointmentConfirmed extends Notification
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
        $a = $this->appointment->loadMissing(['medicalService', 'location']);

        return (new MailMessage)
            ->subject('Prenotazione confermata — ' . config('app.name'))
            ->greeting('Ciao ' . trim((string) ($notifiable->first_name ?? '')) . ',')
            ->line('La tua prenotazione è stata confermata dallo studio.')
            ->line('Prestazione: ' . ($a->medicalService?->name ?? '—'))
            ->line('Data: ' . $a->appointment_date->format('d/m/Y') . ' alle ' . substr($a->start_time, 0, 5))
            ->line('Sede: ' . ($a->location?->name ?? '—'))
            ->line('Ti aspettiamo!')
            ->salutation('— ' . config('app.name'));
    }
}
