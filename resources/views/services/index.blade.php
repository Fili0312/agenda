@extends('layouts.management')

@section('title', 'Prestazioni')
@section('heading', 'Prestazioni')

@section('content')
<div class="mgmt-grid">
    {{-- Colonna form: crea/modifica prestazione --}}
    <section class="card mgmt-form-card">
        <h2 class="card-title" id="form-title">Nuova prestazione</h2>

        <form method="POST" id="service-form" action="{{ route('services.store') }}">
            @csrf
            <input type="hidden" name="_method" id="form-method" value="POST" disabled>

            <div class="form-group">
                <label for="name">Nome prestazione *</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="duration_minutes">Durata (minuti) *</label>
                    <input type="number" id="duration_minutes" name="duration_minutes"
                           min="5" max="480" step="5" value="{{ old('duration_minutes', 15) }}" required>
                </div>
                <div class="form-group">
                    <label for="color">Colore *</label>
                    <input type="color" id="color" name="color" value="{{ old('color', '#2f6df6') }}" required>
                </div>
            </div>

            <div class="panel-actions">
                <button type="button" class="btn btn-ghost" id="reset-form" hidden>Annulla modifica</button>
                <button type="submit" class="btn btn-primary" id="submit-btn">Salva prestazione</button>
            </div>
        </form>
    </section>

    {{-- Colonna elenco --}}
    <section class="card mgmt-list-card">
        <h2 class="card-title">Prestazioni ({{ $services->count() }})</h2>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Colore</th>
                        <th>Nome</th>
                        <th>Durata</th>
                        <th class="col-actions">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr
                            data-id="{{ $service->id }}"
                            data-name="{{ $service->name }}"
                            data-duration_minutes="{{ $service->duration_minutes }}"
                            data-color="{{ $service->color }}"
                            data-update-url="{{ route('services.update', $service) }}">
                            <td data-label="Colore"><span class="color-swatch" style="background: {{ $service->color }}"></span> {{ $service->color }}</td>
                            <td data-label="Nome"><strong>{{ $service->name }}</strong></td>
                            <td data-label="Durata">{{ $service->duration_minutes }} min</td>
                            <td class="col-actions" data-label="Azioni">
                                <button type="button" class="btn-mini js-edit" data-entity="service">Modifica</button>
                                <form method="POST" action="{{ route('services.destroy', $service) }}"
                                      onsubmit="return confirm('Eliminare la prestazione «{{ $service->name }}»?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-mini btn-mini-danger">Elimina</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-row">Nessuna prestazione.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
