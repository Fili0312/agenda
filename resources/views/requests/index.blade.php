@extends('layouts.management')

@section('title', 'Richieste di prenotazione')
@section('heading', 'Richieste di prenotazione')

@section('content')
<section class="card mgmt-list-card">
    <h2 class="card-title">Da confermare ({{ $requests->count() }})</h2>
    <p class="login-subtitle">Prenotazioni inviate dai pazienti tramite app, in attesa di conferma.</p>

    <div class="table-wrap">
        <table class="data-table data-table-collapsible">
            <thead>
                <tr>
                    <th>Paziente</th>
                    <th>Prestazione</th>
                    <th>Data e ora</th>
                    <th>Sede</th>
                    <th>Note</th>
                    <th class="col-actions">Azioni</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests as $req)
                    <tr>
                        <td data-label="Paziente"><strong>{{ $req->patient?->full_name ?? '—' }}</strong></td>
                        <td data-label="Prestazione">{{ $req->medicalService?->name ?? '—' }}</td>
                        <td data-label="Data e ora">{{ $req->appointment_date->format('d/m/Y') }} · {{ substr($req->start_time, 0, 5) }}–{{ substr($req->end_time, 0, 5) }}</td>
                        <td data-label="Sede">{{ $req->location?->name ?? '—' }}</td>
                        <td data-label="Note">{{ $req->notes ?: '—' }}</td>
                        <td class="col-actions" data-label="Azioni">
                            <form method="POST" action="{{ route('requests.confirm', $req) }}">
                                @csrf
                                <button type="submit" class="btn-mini">Conferma</button>
                            </form>
                            <form method="POST" action="{{ route('requests.reject', $req) }}"
                                  onsubmit="return confirm('Rifiutare la richiesta di {{ $req->patient?->full_name }}?');">
                                @csrf
                                <button type="submit" class="btn-mini btn-mini-danger">Rifiuta</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Nessuna richiesta in attesa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
