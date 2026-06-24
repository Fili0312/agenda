@extends('layouts.management')

@section('title', 'Cerca appuntamenti')
@section('heading', 'Cerca appuntamenti')

@section('content')
<section class="card">
    <div class="card-head-row">
        <h2 class="card-title">Appuntamenti di un paziente</h2>
        <form method="GET" action="{{ route('appointments.search') }}" class="inline-search">
            <input type="text" name="q" value="{{ $q }}"
                   placeholder="Nome, cognome o codice fiscale…" autofocus>
            <button type="submit" class="btn btn-primary">Cerca</button>
        </form>
    </div>

    @if (! $searched)
        <p class="import-hint">
            Scrivi <strong>nome</strong>, <strong>cognome</strong> o <strong>codice fiscale</strong>
            e premi <em>Cerca</em>: vedrai tutti gli appuntamenti — passati e futuri — di quel paziente.
        </p>
    @elseif ($upcoming->isEmpty() && $past->isEmpty())
        <p class="empty-row">Nessun appuntamento trovato per «{{ $q }}».</p>
    @else
        @include('reports.partials.appointments-table', [
            'title' => 'Prossimi appuntamenti (' . $upcoming->count() . ')',
            'rows'  => $upcoming,
            'empty' => 'Nessun appuntamento futuro.',
        ])

        @include('reports.partials.appointments-table', [
            'title' => 'Appuntamenti passati (' . $past->count() . ')',
            'rows'  => $past,
            'empty' => 'Nessun appuntamento passato.',
        ])
    @endif
</section>
@endsection
