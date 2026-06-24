{{-- Tabella di appuntamenti. Variabili: $title, $rows (Collection), $empty. --}}
<h3 class="card-subtitle">{{ $title }}</h3>

<div class="table-wrap">
    <table class="data-table data-table-collapsible">
        <thead>
            <tr>
                <th>Data</th>
                <th>Orario</th>
                <th>Paziente</th>
                <th>Prestazione</th>
                <th>Ambulatorio</th>
                <th class="col-actions">Agenda</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $appt)
                <tr>
                    <td data-label="Data">
                        <strong>{{ $appt->appointment_date->format('d/m/Y') }}</strong>
                        <small class="muted">{{ ucfirst($appt->appointment_date->locale('it')->isoFormat('ddd')) }}</small>
                    </td>
                    <td data-label="Orario">{{ substr($appt->start_time, 0, 5) }}–{{ substr($appt->end_time, 0, 5) }}</td>
                    <td data-label="Paziente"><strong>{{ $appt->patient?->full_name ?: '—' }}</strong></td>
                    <td data-label="Prestazione">{{ $appt->medicalService?->name ?: '—' }}</td>
                    <td data-label="Ambulatorio">{{ $appt->location?->name ?: '—' }}</td>
                    <td class="col-actions" data-label="Agenda">
                        <a class="btn-mini" href="{{ route('agenda.index', ['date' => $appt->appointment_date->toDateString()]) }}">Apri</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">{{ $empty }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
