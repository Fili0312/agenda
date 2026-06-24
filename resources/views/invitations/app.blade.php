@extends('layouts.app')

@section('title', 'Attiva il tuo account — Agenda')

@php
    $greeting = 'Ciao ' . trim((string) $firstName)
        . ($doctorName ? ', ' . $doctorName . ' ti ha invitato' : '');
@endphp

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Attiva il tuo account</h1>
        <p class="login-subtitle">
            {{ $greeting }} a usare l'app per prenotare le visite e gestire i tuoi appuntamenti.
        </p>

        <a href="agenda://invite/{{ $token }}" class="btn btn-primary btn-block">Apri nell'app</a>

        <p class="login-subtitle" style="margin-top:1rem;">
            Non hai ancora l'app? Scaricala dallo store, poi tocca di nuovo il link ricevuto via email
            per attivare l'account e scegliere la password.
        </p>

        <p class="login-subtitle" style="margin-top:1rem;text-align:center;font-size:.85em;color:#94a3b8;">
            Codice invito: <code>{{ $token }}</code>
        </p>
    </div>
</div>
@endsection
