@extends('layouts.management')

@section('title', 'Ambulatori')
@section('heading', 'Ambulatori')

@section('content')
<div class="mgmt-grid">
    {{-- Colonna form: crea/modifica ambulatorio --}}
    <section class="card mgmt-form-card">
        <h2 class="card-title" id="form-title">Nuovo ambulatorio</h2>

        <form method="POST" id="location-form" action="{{ route('locations.store') }}">
            @csrf
            <input type="hidden" name="_method" id="form-method" value="POST" disabled>

            <div class="form-group">
                <label for="name">Nome ambulatorio *</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       placeholder="Es. Ambulatorio 1" required>
            </div>

            <div class="panel-actions">
                <button type="button" class="btn btn-ghost" id="reset-form" hidden>Annulla modifica</button>
                <button type="submit" class="btn btn-primary" id="submit-btn">Salva ambulatorio</button>
            </div>
        </form>
    </section>

    {{-- Colonna elenco --}}
    <section class="card mgmt-list-card">
        <h2 class="card-title">Ambulatori ({{ $locations->count() }})</h2>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Appuntamenti</th>
                        <th class="col-actions">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $location)
                        <tr
                            data-id="{{ $location->id }}"
                            data-name="{{ $location->name }}"
                            data-update-url="{{ route('locations.update', $location) }}">
                            <td data-label="Nome"><strong>{{ $location->name }}</strong></td>
                            <td data-label="Appuntamenti">{{ $location->appointments_count }}</td>
                            <td class="col-actions" data-label="Azioni">
                                <button type="button" class="btn-mini js-edit" data-entity="location">Modifica</button>
                                <form method="POST" action="{{ route('locations.destroy', $location) }}"
                                      onsubmit="return confirm('Eliminare «{{ $location->name }}»?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-mini btn-mini-danger">Elimina</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-row">Nessun ambulatorio.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
