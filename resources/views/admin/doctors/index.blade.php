@extends('admin.layout')

@section('title', 'Medici')
@section('heading', 'Gestione medici')

@php
    $statusMeta = [
        'attivo'         => ['Attivo', '#047857', '#ecfdf5'],
        'in_attesa'      => ['In attesa di registrazione', '#92400e', '#fffbeb'],
        'invito_scaduto' => ['Invito scaduto', '#b91c1c', '#fef2f2'],
        'sospeso'        => ['Sospeso', '#475569', '#f1f5f9'],
    ];
@endphp

@section('content')
<div class="mgmt-grid">
    {{-- Form invito medico --}}
    <section class="card mgmt-form-card">
        <h2 class="card-title">Invita un medico</h2>
        <p class="login-subtitle">Riceverà un'email con un link monouso per impostare la password.</p>

        <form method="POST" action="{{ route('admin.doctors.store') }}">
            @csrf
            <div class="form-group">
                <label for="name">Nome e cognome *</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="panel-actions">
                <button type="submit" class="btn btn-primary">Invia invito</button>
            </div>
        </form>
    </section>

    {{-- Elenco medici --}}
    <section class="card mgmt-list-card">
        <h2 class="card-title">Medici ({{ $doctors->count() }}) · attivi {{ $active }} · in attesa {{ $pending }}</h2>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Medico</th>
                        <th>Email</th>
                        <th>Stato</th>
                        <th class="col-actions">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($doctors as $doctor)
                        @php($status = $doctor->doctorStatus())
                        @php([$label, $fg, $bg] = $statusMeta[$status])
                        <tr>
                            <td data-label="Medico"><strong>{{ $doctor->name }}</strong></td>
                            <td data-label="Email">{{ $doctor->email }}</td>
                            <td data-label="Stato">
                                <span class="badge" style="color: {{ $fg }}; background: {{ $bg }};">{{ $label }}</span>
                            </td>
                            <td class="col-actions" data-label="Azioni">
                                @if (in_array($status, ['in_attesa', 'invito_scaduto'], true))
                                    <form method="POST" action="{{ route('admin.doctors.resend', $doctor) }}">
                                        @csrf
                                        <button type="submit" class="btn-mini">Reinvia invito</button>
                                    </form>
                                @elseif ($status === 'attivo')
                                    <form method="POST" action="{{ route('admin.doctors.suspend', $doctor) }}">
                                        @csrf
                                        <button type="submit" class="btn-mini">Sospendi</button>
                                    </form>
                                @elseif ($status === 'sospeso')
                                    <form method="POST" action="{{ route('admin.doctors.activate', $doctor) }}">
                                        @csrf
                                        <button type="submit" class="btn-mini">Riattiva</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.doctors.destroy', $doctor) }}"
                                      onsubmit="return confirm('Eliminare il medico «{{ $doctor->name }}» e tutti i suoi dati?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-mini btn-mini-danger">Elimina</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">Nessun medico ancora invitato.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
