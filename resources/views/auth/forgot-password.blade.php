@extends('layouts.app')

@section('title', 'Password dimenticata — Agenda')

@section('body')
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Password dimenticata</h1>
        <p class="login-subtitle">Inserisci la tua email: ti invieremo un link per reimpostare la password.</p>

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

        <form method="POST" action="{{ route('password.email') }}" class="login-form">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       required autofocus autocomplete="username">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Invia link di reset</button>
        </form>

        <p class="login-subtitle" style="margin-top:1rem;text-align:center;">
            <a href="{{ route('login') }}">Torna all'accesso</a>
        </p>
    </div>
</div>
@endsection
