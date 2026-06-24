@extends('layouts.app')

@section('title', 'Accesso amministratore')

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Amministrazione</h1>
        <p class="login-subtitle">Accesso riservato</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login') }}" class="login-form">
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
    </div>
</div>
@endsection
