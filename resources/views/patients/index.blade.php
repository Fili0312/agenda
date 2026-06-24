@extends('layouts.management')

@section('title', 'Anagrafica pazienti')
@section('heading', 'Anagrafica pazienti')

@php
    $appStatusMeta = [
        'attivo'         => ['Attivo', '#047857', '#ecfdf5'],
        'invitato'       => ['Invitato', '#92400e', '#fffbeb'],
        'invito_scaduto' => ['Invito scaduto', '#b91c1c', '#fef2f2'],
        'nessuno'        => ['—', '#475569', '#f1f5f9'],
    ];
@endphp

@section('content')
{{-- ============ Importa anagrafica da Excel/CSV ============ --}}
<section class="card import-card">
    <div class="card-head-row">
        <h2 class="card-title">Importa anagrafica da Excel</h2>
    </div>
    <p class="import-hint">
        Carica un file <strong>.xls / .xlsx / .csv</strong> con le colonne
        <em>Cognome, Nome, Sesso, Nascita, Codice fiscale, Scad. Tessera, Indirizzo</em>.
        L'anagrafica viene <strong>sincronizzata</strong> sul codice fiscale: i nuovi vengono creati,
        quelli con dati diversi aggiornati, i mancanti eliminati
        (i pazienti con appuntamenti vengono mantenuti). Vedrai un'anteprima prima di applicare.
    </p>

    <form id="import-form" action="{{ route('patients.import') }}" method="POST"
          enctype="multipart/form-data" class="import-form">
        @csrf
        <input type="file" id="import-file" name="import" accept=".xls,.xlsx,.csv" required>
        <button type="submit" class="btn btn-primary" id="import-analyze">Analizza file</button>
    </form>

    <div id="import-preview" class="import-preview" hidden></div>
</section>

<div class="mgmt-grid">
    {{-- Colonna form: crea/modifica paziente --}}
    <section class="card mgmt-form-card">
        <h2 class="card-title" id="form-title">Nuovo paziente</h2>

        <form method="POST" id="patient-form" action="{{ route('patients.store') }}">
            @csrf
            {{-- Per la modifica, il JS imposta _method=PUT e l'action --}}
            <input type="hidden" name="_method" id="form-method" value="POST" disabled>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="first_name">Nome *</label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Cognome *</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" required>
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="fiscal_code">Codice fiscale</label>
                    <input type="text" id="fiscal_code" name="fiscal_code" value="{{ old('fiscal_code') }}">
                </div>
                <div class="form-group">
                    <label for="birth_date">Data di nascita</label>
                    <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}">
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="sex">Sesso</label>
                    <select id="sex" name="sex">
                        <option value="">—</option>
                        <option value="M" @selected(old('sex') === 'M')>M</option>
                        <option value="F" @selected(old('sex') === 'F')>F</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="health_card_expiry">Scad. tessera</label>
                    <input type="date" id="health_card_expiry" name="health_card_expiry" value="{{ old('health_card_expiry') }}">
                </div>
            </div>

            <div class="form-group">
                <label for="address">Indirizzo</label>
                <input type="text" id="address" name="address" value="{{ old('address') }}">
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="phone">Telefono</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}">
                </div>
            </div>

            <div class="panel-actions">
                <button type="button" class="btn btn-ghost" id="reset-form" hidden>Annulla modifica</button>
                <button type="submit" class="btn btn-primary" id="submit-btn">Salva paziente</button>
            </div>
        </form>
    </section>

    {{-- Colonna elenco --}}
    <section class="card mgmt-list-card">
        <div class="card-head-row">
            <h2 class="card-title">Pazienti ({{ $patients->total() }})</h2>
            <form method="GET" action="{{ route('patients.index') }}" class="inline-search">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cerca nome / CF…">
                <button type="submit" class="btn btn-light">Cerca</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table data-table-collapsible">
                <thead>
                    <tr>
                        <th>Cognome e nome</th>
                        <th>Codice fiscale</th>
                        <th>Telefono</th>
                        <th>Email</th>
                        <th>Nascita</th>
                        <th>Scad. tessera</th>
                        <th>App</th>
                        <th class="col-actions">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr
                            data-id="{{ $patient->id }}"
                            data-first_name="{{ $patient->first_name }}"
                            data-last_name="{{ $patient->last_name }}"
                            data-sex="{{ $patient->sex }}"
                            data-fiscal_code="{{ $patient->fiscal_code }}"
                            data-phone="{{ $patient->phone }}"
                            data-email="{{ $patient->email }}"
                            data-address="{{ $patient->address }}"
                            data-birth_date="{{ $patient->birth_date?->toDateString() }}"
                            data-health_card_expiry="{{ $patient->health_card_expiry?->toDateString() }}"
                            data-update-url="{{ route('patients.update', $patient) }}">
                            <td data-label="Cognome e nome"><strong>{{ $patient->last_name }}</strong> {{ $patient->first_name }}</td>
                            <td data-label="Codice fiscale">{{ $patient->fiscal_code ?: '—' }}</td>
                            <td data-label="Telefono">{{ $patient->phone ?: '—' }}</td>
                            <td data-label="Email">{{ $patient->email ?: '—' }}</td>
                            <td data-label="Nascita">{{ $patient->birth_date?->format('d/m/Y') ?: '—' }}</td>
                            <td data-label="Scad. tessera">{{ $patient->health_card_expiry?->format('d/m/Y') ?: '—' }}</td>
                            @php($appStatus = $patient->appStatus())
                            @php([$appLabel, $appFg, $appBg] = $appStatusMeta[$appStatus])
                            <td data-label="App">
                                <span class="badge" style="color: {{ $appFg }}; background: {{ $appBg }};">{{ $appLabel }}</span>
                            </td>
                            <td class="col-actions" data-label="Azioni">
                                <button type="button" class="btn-mini js-edit" data-entity="patient">Modifica</button>
                                @if ($appStatus !== 'attivo' && $patient->email)
                                    <form method="POST" action="{{ route('patients.invite', $patient) }}">
                                        @csrf
                                        <button type="submit" class="btn-mini">{{ $appStatus === 'nessuno' ? 'Invita app' : 'Reinvia' }}</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('patients.destroy', $patient) }}"
                                      onsubmit="return confirm('Eliminare {{ $patient->last_name }} {{ $patient->first_name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-mini btn-mini-danger">Elimina</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Nessun paziente trovato.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($patients->hasPages())
            <div class="pagination">
                @if ($patients->onFirstPage())
                    <span class="page-btn disabled"><x-icon name="chevron-left" size="sm" /> Prec</span>
                @else
                    <a class="page-btn" href="{{ $patients->previousPageUrl() }}"><x-icon name="chevron-left" size="sm" /> Prec</a>
                @endif
                <span class="page-info">Pagina {{ $patients->currentPage() }} di {{ $patients->lastPage() }}</span>
                @if ($patients->hasMorePages())
                    <a class="page-btn" href="{{ $patients->nextPageUrl() }}">Succ <x-icon name="chevron-right" size="sm" /></a>
                @else
                    <span class="page-btn disabled">Succ <x-icon name="chevron-right" size="sm" /></span>
                @endif
            </div>
        @endif
    </section>
</div>
@endsection
