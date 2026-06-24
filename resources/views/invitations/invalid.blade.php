@extends('layouts.app')

@section('title', 'Invito non valido — Agenda')

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Invito non valido</h1>
        <p class="login-subtitle">
            Questo link di invito non è valido, è scaduto oppure è già stato utilizzato.
            Contatta l'amministratore per riceverne uno nuovo.
        </p>
        <p class="login-subtitle" style="margin-top:1rem;text-align:center;">
            <a href="{{ route('login') }}">Vai all'accesso</a>
        </p>
    </div>
</div>
@endsection
