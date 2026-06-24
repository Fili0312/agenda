@extends('layouts.app')

@section('title', 'Agenda Medica')

@section('body')
{{--
    Dati iniziali per il bootstrap del frontend.
    Il JS legge window.__AGENDA__ per generare slot, render appuntamenti, ecc.
--}}
<script>
    window.__AGENDA__ = @json($bootstrap);
    window.__ROUTES__ = {
        day:            "{{ route('agenda.day') }}",
        week:           "{{ route('agenda.week') }}",
        storeAppointment: "{{ route('appointments.store') }}",
        patientSearch:  "{{ route('patients.search') }}",
    };
</script>

<div class="agenda-app">
    {{-- Barra superiore turchese --}}
    @include('agenda.partials.topbar')

    <div class="agenda-body">
        {{-- Sidebar prestazioni --}}
        @include('agenda.partials.services-sidebar', ['services' => $bootstrap['services']])

        {{-- Timeline giornaliera --}}
        @include('agenda.partials.schedule')
    </div>

    {{-- Pannello laterale di prenotazione (nascosto di default) --}}
    @include('agenda.partials.booking-panel', [
        'services'  => $bootstrap['services'],
        'locations' => $bootstrap['locations'],
    ])

    {{-- Overlay per oscurare lo sfondo quando il pannello è aperto --}}
    <div class="panel-backdrop" id="panel-backdrop" hidden></div>

    {{-- Area notifiche (errori / successi) --}}
    <div class="toast-container" id="toast-container" aria-live="polite"></div>
</div>
@endsection
