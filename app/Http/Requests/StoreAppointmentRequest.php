<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validazione della creazione di una prenotazione.
 *
 * Il paziente può essere:
 *  - esistente  -> viene passato "patient_id";
 *  - nuovo      -> vengono passati i campi anagrafici (almeno nome e cognome).
 *
 * L'ora di fine NON viene presa dal client: viene ricalcolata dal controller
 * in base alla durata della prestazione, per non fidarsi dei dati del browser.
 */
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Il paziente è "nuovo" quando non è stato selezionato un id esistente.
        $newPatient = ! $this->filled('patient_id');

        return [
            // --- Appuntamento ---
            'medical_service_id' => ['required', 'integer', 'exists:medical_services,id'],
            'location_id'        => ['required', 'integer', 'exists:locations,id'],
            'appointment_date'   => ['required', 'date_format:Y-m-d'],
            'start_time'         => ['required', 'date_format:H:i'],
            'notes'              => ['nullable', 'string', 'max:2000'],

            // --- Paziente esistente ---
            'patient_id'         => ['nullable', 'integer', 'exists:patients,id'],

            // --- Paziente nuovo (richiesto solo se non c'è patient_id) ---
            // Per la prenotazione veloce basta il nome: il cognome è opzionale.
            'first_name'  => [$newPatient ? 'required' : 'nullable', 'string', 'max:100'],
            'last_name'   => ['nullable', 'string', 'max:100'],
            'fiscal_code' => ['nullable', 'string', 'max:32'],
            'phone'       => ['nullable', 'string', 'max:40'],
            'email'       => ['nullable', 'email', 'max:255'],
            'birth_date'  => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'medical_service_id.required' => 'Seleziona una prestazione.',
            'location_id.required'        => 'Seleziona un luogo.',
            'appointment_date.required'   => 'La data è obbligatoria.',
            'start_time.required'         => 'Seleziona uno slot orario.',
            'first_name.required'         => 'Il nome del paziente è obbligatorio.',
            'last_name.required'          => 'Il cognome del paziente è obbligatorio.',
            'email.email'                 => 'Inserisci un indirizzo email valido.',
        ];
    }
}
