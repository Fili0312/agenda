<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Agenda Medica')</title>
    @vite(['resources/css/agenda.css', 'resources/js/agenda.js'])
</head>
<body>
    @yield('body')
</body>
</html>
