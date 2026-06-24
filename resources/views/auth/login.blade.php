@extends('layouts.app')

@section('title', 'Accesso — Agenda Medica')

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Agenda Medica</h1>
        <p class="login-subtitle">Accedi per gestire l'agenda ambulatoriale</p>

        @if (session('status'))
            <div class="alert alert-success" role="alert">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="login-form">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       required autofocus autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       required autocomplete="current-password">
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="remember" value="1">
                <span>Ricordami</span>
            </label>

            <button type="submit" class="btn btn-primary btn-block">Accedi</button>
        </form>

        <p class="login-subtitle" style="margin-top:0.75rem;text-align:center;">
            <a href="{{ route('password.request') }}">Password dimenticata?</a>
        </p>
    </div>
</div>
@endsection
