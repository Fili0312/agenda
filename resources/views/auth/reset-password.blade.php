@extends('layouts.app')

@section('title', 'Reimposta password — Agenda')

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Reimposta password</h1>
        <p class="login-subtitle">Scegli una nuova password per il tuo account.</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="login-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                       required autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Nuova password</label>
                <input type="password" id="password" name="password"
                       required autofocus autocomplete="new-password">
            </div>

            <div class="form-group">
                <label for="password_confirmation">Conferma nuova password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       required autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Aggiorna password</button>
        </form>

        <p class="login-subtitle" style="margin-top:1rem;text-align:center;">
            <a href="{{ route('login') }}">Torna all'accesso</a>
        </p>
    </div>
</div>
@endsection
