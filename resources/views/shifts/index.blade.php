@extends('layouts.management')

@section('title', 'Turni')
@section('heading', 'Turni e orari')

@php
    $days = [1 => 'Lunedì', 2 => 'Martedì', 3 => 'Mercoledì', 4 => 'Giovedì', 5 => 'Venerdì', 6 => 'Sabato', 7 => 'Domenica'];
@endphp

@section('content')
<div class="shifts-layout">
    {{-- ============ Orari settimanali ricorrenti ============ --}}
    <section class="card">
        <h2 class="card-title">Orari settimanali</h2>
        <p class="card-sub">Imposta le fasce di lavoro per ogni giorno: valgono ogni settimana finché non le cambi.</p>

        <div class="week-grid">
            @foreach ($days as $num => $label)
                @php $dayShifts = $shiftsByDay->get($num); @endphp
                <div class="day-card {{ $dayShifts ? '' : 'is-closed' }}">
                    <div class="day-head">
                        <span class="day-name">{{ $label }}</span>
                        <span class="day-state">{{ $dayShifts ? '' : 'Chiuso' }}</span>
                    </div>

                    {{-- Fasce esistenti --}}
                    <div class="day-ranges">
                        @forelse ($dayShifts ?? [] as $shift)
                            <div class="range-chip">
                                <span>{{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }}</span>
                                <form method="POST" action="{{ route('shifts.destroy', $shift) }}"
                                      onsubmit="return confirm('Rimuovere questa fascia?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="chip-x" aria-label="Rimuovi fascia"><x-icon name="x" size="sm" /></button>
                                </form>
                            </div>
                        @empty
                            <span class="day-empty">Nessuna fascia</span>
                        @endforelse
                    </div>

                    {{-- Aggiunta rapida --}}
                    <div class="quick-add">
                        <form method="POST" action="{{ route('shifts.store') }}">
                            @csrf
                            <input type="hidden" name="day_of_week" value="{{ $num }}">
                            <input type="hidden" name="start_time" value="08:00">
                            <input type="hidden" name="end_time" value="13:00">
                            <button type="submit" class="btn-mini">+ Mattina</button>
                        </form>
                        <form method="POST" action="{{ route('shifts.store') }}">
                            @csrf
                            <input type="hidden" name="day_of_week" value="{{ $num }}">
                            <input type="hidden" name="start_time" value="15:00">
                            <input type="hidden" name="end_time" value="19:00">
                            <button type="submit" class="btn-mini">+ Pomeriggio</button>
                        </form>
                    </div>

                    {{-- Aggiunta personalizzata --}}
                    <form method="POST" action="{{ route('shifts.store') }}" class="custom-add">
                        @csrf
                        <input type="hidden" name="day_of_week" value="{{ $num }}">
                        <input type="time" name="start_time" value="09:00" aria-label="Inizio">
                        <span>→</span>
                        <input type="time" name="end_time" value="12:00" aria-label="Fine">
                        <button type="submit" class="btn-mini">Aggiungi</button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ Eccezioni per data ============ --}}
    <section class="card">
        <h2 class="card-title">Eccezioni (giorni speciali)</h2>
        <p class="card-sub">Chiudi un giorno specifico (festivo, ferie) o imposta orari diversi solo per quella data.
            Hanno priorità sugli orari settimanali.</p>

        <form method="POST" action="{{ route('exceptions.store') }}" id="exception-form" class="exception-form">
            @csrf
            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="exc-date">Data *</label>
                    <input type="date" id="exc-date" name="date" required>
                </div>
                <div class="form-group">
                    <label for="exc-note">Nota (es. "Festivo")</label>
                    <input type="text" id="exc-note" name="note" maxlength="120">
                </div>
            </div>

            <div class="form-group">
                <span class="radio-label">Cosa succede questo giorno?</span>
                <label class="radio-row">
                    <input type="radio" name="mode" value="closed" checked> Chiuso tutto il giorno
                </label>
                <label class="radio-row">
                    <input type="radio" name="mode" value="custom"> Orari speciali
                </label>
            </div>

            {{-- Fasce speciali (mostrate solo se "Orari speciali") --}}
            <div id="exc-ranges" hidden>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label>Fascia 1 — inizio</label>
                        <input type="time" name="ranges[0][start]">
                    </div>
                    <div class="form-group">
                        <label>Fascia 1 — fine</label>
                        <input type="time" name="ranges[0][end]">
                    </div>
                </div>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label>Fascia 2 — inizio</label>
                        <input type="time" name="ranges[1][start]">
                    </div>
                    <div class="form-group">
                        <label>Fascia 2 — fine</label>
                        <input type="time" name="ranges[1][end]">
                    </div>
                </div>
            </div>

            <div class="panel-actions">
                <button type="submit" class="btn btn-primary">Salva eccezione</button>
            </div>
        </form>

        <h3 class="card-subtitle">Prossime eccezioni</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Data</th><th>Stato</th><th>Nota</th><th class="col-actions">Azioni</th></tr>
                </thead>
                <tbody>
                    @forelse ($exceptions as $exc)
                        <tr>
                            <td data-label="Data"><strong>{{ $exc->date->locale('it')->isoFormat('ddd D MMM YYYY') }}</strong></td>
                            <td data-label="Stato">
                                @if ($exc->is_closed)
                                    <span class="tag tag-red">Chiuso</span>
                                @else
                                    <span class="tag tag-blue">
                                        @foreach ($exc->custom_ranges ?? [] as $r)
                                            {{ substr($r[0], 0, 5) }}–{{ substr($r[1], 0, 5) }}@if(!$loop->last), @endif
                                        @endforeach
                                    </span>
                                @endif
                            </td>
                            <td data-label="Nota">{{ $exc->note ?: '—' }}</td>
                            <td class="col-actions" data-label="Azioni">
                                <form method="POST" action="{{ route('exceptions.destroy', $exc) }}"
                                      onsubmit="return confirm('Rimuovere questa eccezione?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-mini btn-mini-danger">Elimina</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">Nessuna eccezione in programma.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
