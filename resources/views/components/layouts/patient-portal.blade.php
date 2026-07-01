@props(['title' => 'Portal do Paciente'])
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · NephroCore</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-[var(--nc-bg)] text-slate-900">
    <x-patient-portal.header />
    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
        @if(session('success'))<div class="mb-4 rounded-[var(--nc-radius-sm)] border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if(session('warning'))<div class="mb-4 rounded-[var(--nc-radius-sm)] border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">{{ session('warning') }}</div>@endif
        {{ $slot }}
    </main>
    <x-layouts.footer />
</body>
</html>
