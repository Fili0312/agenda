@extends('layouts.app')

@section('title', 'Completa la registrazione — Agenda')

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Completa la registrazione</h1>
        <p class="login-subtitle">Ciao {{ $name }}, imposta la password per attivare il tuo account.</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('invitation.store', ['token' => $token]) }}" class="login-form">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" value="{{ $email }}" readonly>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       required autofocus autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="password_confirmation">Conferma password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       required autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Attiva account</button>
        </form>
    </div>
</div>
@endsection
