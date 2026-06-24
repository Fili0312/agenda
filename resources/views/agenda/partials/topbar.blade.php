{{-- Barra superiore turchese: navigazione tra i giorni dell'agenda.
     Le destinazioni (Cerca, Pazienti, …) vivono nel menu ☰ a tutte le
     larghezze, così la barra resta pulita. --}}
<header class="topbar topbar-agenda">
    <div class="topbar-left">
        <span class="topbar-brand">Agenda Medica</span>
    </div>

    <div class="topbar-center">
        {{-- Selettore vista: giorno singolo oppure intera settimana. --}}
        <div class="view-switch" role="group" aria-label="Tipo di vista">
            <button type="button" class="view-btn" id="view-day" aria-pressed="true">Giorno</button>
            <button type="button" class="view-btn" id="view-week" aria-pressed="false">Settimana</button>
        </div>

        {{-- Menu: intervallo delle fasce orarie (passo della timeline). --}}
        <label class="slot-select" title="Intervallo delle fasce orarie">
            <select id="slot-size" aria-label="Intervallo delle fasce orarie">
                <option value="10">Fasce 10 min</option>
                <option value="5">Fasce 5 min</option>
            </select>
        </label>

        <div class="date-nav">
            <button type="button" class="nav-btn" id="prev-day" aria-label="Periodo precedente"><x-icon name="chevron-left" /></button>

            {{-- Cliccando l'etichetta si apre il calendario (giorno/mese/anno). --}}
            <div class="date-display" id="date-display" role="button" tabindex="0"
                 aria-haspopup="dialog" aria-expanded="false" aria-label="Apri calendario">
                <span id="current-date-label">—</span>
                <x-icon name="chevron-down" size="sm" class="cal-caret" />
            </div>

            <button type="button" class="nav-btn" id="next-day" aria-label="Periodo successivo"><x-icon name="chevron-right" /></button>

            {{-- "Oggi" accanto alle frecce e al calendario. --}}
            <button type="button" class="btn btn-light" id="today-btn"><x-icon name="calendar-check" size="sm" /> Oggi</button>
        </div>
    </div>

    {{-- Pulsante ☰ (sempre visibile): apre il menu delle destinazioni. --}}
    <div class="topbar-actions">
        <button type="button" class="nav-menu-btn" id="nav-menu-btn"
                aria-label="Apri menu" aria-controls="topbar-menu" aria-expanded="false"><x-icon name="menu" /></button>
    </div>

    {{-- Menu a comparsa (drawer da destra) con tutte le destinazioni. --}}
    <nav class="topbar-right" id="topbar-menu" aria-label="Menu principale">
        <a class="btn btn-light" href="{{ route('requests.index') }}"><x-icon name="calendar-check" size="sm" /> Richieste
            @if (($pendingRequestsCount ?? 0) > 0)
                <span class="badge" style="color:#92400e;background:#fffbeb;margin-left:.35rem;">{{ $pendingRequestsCount }}</span>
            @endif
        </a>
        <a class="btn btn-light" href="{{ route('appointments.search') }}"><x-icon name="search" size="sm" /> Cerca appuntamenti</a>
        <a class="btn btn-light" href="{{ route('patients.index') }}"><x-icon name="users" size="sm" /> Pazienti</a>
        <a class="btn btn-light" href="{{ route('services.index') }}"><x-icon name="stethoscope" size="sm" /> Prestazioni</a>
        <a class="btn btn-light" href="{{ route('locations.index') }}"><x-icon name="map-pin" size="sm" /> Ambulatori</a>
        <a class="btn btn-light" href="{{ route('shifts.index') }}"><x-icon name="clock" size="sm" /> Turni</a>
        <a class="btn btn-light" href="{{ route('statistics.index') }}"><x-icon name="chart-column" size="sm" /> Statistiche</a>
        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="btn btn-light"><x-icon name="log-out" size="sm" /> Esci</button>
        </form>
    </nav>

    {{-- Sfondo scuro dietro al drawer. --}}
    <div class="menu-backdrop" id="menu-backdrop" hidden></div>
</header>
