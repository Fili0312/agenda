<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Gestione') — Agenda Medica</title>
    @vite(['resources/css/agenda.css', 'resources/js/management.js'])
</head>
<body>
<div class="mgmt">
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="nav-menu-btn" id="nav-menu-btn"
                    aria-label="Apri menu" aria-controls="topbar-menu" aria-expanded="false"><x-icon name="menu" /></button>
            <span class="topbar-brand">Agenda Medica</span>
        </div>
        <div class="topbar-center">
            <h1 class="mgmt-title">@yield('heading')</h1>
        </div>
        <div class="topbar-right" id="topbar-menu">
            <a class="btn btn-light" href="{{ route('agenda.index') }}"><x-icon name="arrow-left" size="sm" /> Torna all'agenda</a>
            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="btn btn-light"><x-icon name="log-out" size="sm" /> Esci</button>
            </form>
        </div>

        <div class="menu-backdrop" id="menu-backdrop" hidden></div>
    </header>

    <main class="mgmt-body">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                <ul class="alert-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
