{{--
    Area centrale: timeline giornaliera.
    Lo scheletro è vuoto: il JS genera gli slot dai turni e disegna gli
    appuntamenti come card a posizionamento proporzionale.
--}}
<main class="schedule" id="schedule">
    <div class="schedule-empty" id="schedule-empty" hidden>
        <p>Nessun turno configurato per questo giorno.</p>
    </div>

    <div class="schedule-shifts" id="schedule-shifts">
        {{-- riempito dal JS --}}
    </div>
</main>
