@extends('layouts.management')

@section('title', 'Statistiche')
@section('heading', 'Statistiche')

@section('content')
<section class="card">
    <div class="card-head-row">
        <h2 class="card-title">Appuntamenti per periodo</h2>
        <form method="GET" action="{{ route('statistics.index') }}" class="inline-search">
            <label class="range-field">Dal <input type="date" name="from" value="{{ $from }}"></label>
            <label class="range-field">Al <input type="date" name="to" value="{{ $to }}"></label>
            <button type="submit" class="btn btn-primary">Aggiorna</button>
        </form>
    </div>

    <div class="stat-grid">
        <div class="stat-box">
            <span class="stat-num">{{ $total }}</span>
            <span class="stat-label">Visite prenotate nel periodo</span>
        </div>
        <div class="stat-box">
            <span class="stat-num">{{ $perPatient->count() }}</span>
            <span class="stat-label">Pazienti distinti</span>
        </div>
    </div>
</section>

<div class="stat-tables">
    <section class="card">
        <h3 class="card-subtitle">Visite per paziente</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Paziente</th><th class="num">Visite</th></tr>
                </thead>
                <tbody>
                    @forelse ($perPatient as $row)
                        <tr>
                            <td data-label="Paziente">{{ $row->patient?->full_name ?: '—' }}</td>
                            <td class="num" data-label="Visite">{{ $row->cnt }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="empty-row">Nessuna visita nel periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h3 class="card-subtitle">Visite per prestazione</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Prestazione</th><th class="num">Visite</th></tr>
                </thead>
                <tbody>
                    @forelse ($perService as $row)
                        <tr>
                            <td data-label="Prestazione">{{ $row->medicalService?->name ?: '—' }}</td>
                            <td class="num" data-label="Visite">{{ $row->cnt }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="empty-row">Nessuna visita nel periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
