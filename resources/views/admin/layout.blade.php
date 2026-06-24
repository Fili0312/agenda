<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Amministrazione') — {{ config('app.name') }}</title>
    @vite(['resources/css/agenda.css'])
</head>
<body>
<div class="mgmt">
    <header class="topbar">
        <div class="topbar-left">
            <span class="topbar-brand">{{ config('app.name') }} · Admin</span>
        </div>
        <div class="topbar-center">
            <h1 class="mgmt-title">@yield('heading')</h1>
        </div>
        <div class="topbar-right">
            <form method="POST" action="{{ route('admin.logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="btn btn-light">Esci</button>
            </form>
        </div>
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
