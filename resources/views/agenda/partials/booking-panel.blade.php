{{-- Pannello laterale destro: form "Nuova prenotazione". --}}
<aside class="booking-panel" id="booking-panel" aria-hidden="true" aria-labelledby="booking-title">
    <div class="panel-header">
        <h2 id="booking-title">Nuova prenotazione</h2>
        <button type="button" class="panel-close" id="panel-close" aria-label="Chiudi pannello"><x-icon name="x" /></button>
    </div>

    <form id="booking-form" class="panel-body" novalidate>
        @csrf

        {{-- ============ Sezione 1: Dati appuntamento ============ --}}
        <fieldset class="panel-section">
            <legend>Dati appuntamento</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="f-date">Data</label>
                    <input type="text" id="f-date" name="appointment_date_label" readonly>
                    {{-- valore reale (Y-m-d) inviato al backend --}}
                    <input type="hidden" id="f-date-value" name="appointment_date">
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="f-start">Ora inizio</label>
                    <input type="text" id="f-start" name="start_time" readonly>
                </div>
                <div class="form-group">
                    <label for="f-end">Ora fine</label>
                    <input type="text" id="f-end" name="end_time_label" readonly>
                </div>
            </div>

            <div class="form-group">
                <label for="f-service">Tipo di prestazione</label>
                <select id="f-service" name="medical_service_id" required>
                    <option value="">— Seleziona —</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}"
                                data-duration="{{ $service->duration_minutes }}">
                            {{ $service->name }} ({{ $service->duration_minutes }} min)
                        </option>
                    @endforeach
                </select>
                <p class="field-error" data-error-for="medical_service_id"></p>
            </div>

            <div class="form-group">
                <label for="f-location">Luogo</label>
                <select id="f-location" name="location_id" required>
                    <option value="">— Seleziona —</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->name }}</option>
                    @endforeach
                </select>
                <p class="field-error" data-error-for="location_id"></p>
            </div>
        </fieldset>

        {{-- ============ Sezione 2: Dati paziente ============ --}}
        <fieldset class="panel-section">
            <legend>Paziente</legend>

            {{-- Campo unico: cerca un paziente esistente oppure scrivi un nome.
                 Mentre digiti compaiono i risultati; in fondo c'è sempre
                 l'opzione per creare un nuovo paziente. --}}
            <div class="form-group" id="patient-search-group">
                <label for="f-patient-search">Cerca o scrivi un nome</label>
                <input type="text" id="f-patient-search"
                       placeholder="Es. Giulia, Rossi, codice fiscale…"
                       autocomplete="off">
                <ul class="patient-results" id="patient-results" hidden></ul>
                <p class="field-error" data-error-for="first_name"></p>
            </div>

            {{-- Paziente esistente selezionato (badge) --}}
            <div class="selected-patient" id="selected-patient" hidden>
                <span id="selected-patient-name"></span>
                <button type="button" class="link-btn" id="clear-patient">cambia</button>
            </div>
            <input type="hidden" id="f-patient-id" name="patient_id">

            {{-- Campi nuova anagrafica (mostrati solo con "Crea nuovo paziente") --}}
            <div class="new-patient-fields" id="new-patient-fields" hidden>
                <div class="new-patient-head">
                    <span><x-icon name="user-plus" size="sm" /> Nuovo paziente</span>
                    <button type="button" class="link-btn" id="collapse-new">annulla</button>
                </div>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="f-first-name">Nome *</label>
                        <input type="text" id="f-first-name" name="first_name">
                    </div>
                    <div class="form-group">
                        <label for="f-last-name">Cognome</label>
                        <input type="text" id="f-last-name" name="last_name">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="f-fiscal">Codice fiscale</label>
                        <input type="text" id="f-fiscal" name="fiscal_code">
                    </div>
                    <div class="form-group">
                        <label for="f-birth">Data di nascita</label>
                        <input type="date" id="f-birth" name="birth_date">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="f-phone">Telefono</label>
                        <input type="text" id="f-phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="f-email">Email</label>
                        <input type="email" id="f-email" name="email">
                        <p class="field-error" data-error-for="email"></p>
                    </div>
                </div>
            </div>
        </fieldset>

        {{-- ============ Sezione 3: Note ============ --}}
        <fieldset class="panel-section">
            <legend>Note</legend>
            <div class="form-group">
                <label for="f-notes">Note (opzionali)</label>
                <textarea id="f-notes" name="notes" rows="3"></textarea>
            </div>
        </fieldset>

        <div class="panel-actions">
            <button type="button" class="btn btn-ghost" id="cancel-booking">Annulla</button>
            <button type="submit" class="btn btn-primary" id="save-booking">Salva prenotazione</button>
        </div>
    </form>
</aside>
