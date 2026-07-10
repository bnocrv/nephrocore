@props([
    'title' => 'Dashboard',
    'breadcrumbs' => [],
    'active' => 'dashboard',
])

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | NephroCore</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--nc-bg)] text-[var(--nc-text)] antialiased">
    <x-feedback.toast-container />
    @if (config('nephrocore.system.demo_mode'))
        <div class="bg-amber-400 px-4 py-2 text-center text-xs font-bold uppercase tracking-[0.16em] text-amber-950">
            Ambiente de demonstração · dados fictícios para apresentação
        </div>
    @endif
    @if (config('nephrocore.system.mvp_mode'))
        <div class="bg-blue-700 px-4 py-2 text-center text-xs font-bold uppercase tracking-[0.16em] text-white">
            Modo MVP SaaS ativo · navegação reduzida para primeira venda
        </div>
    @endif
    <div class="nc-shell min-h-screen" data-sidebar-shell data-sidebar-state="closed">
        <div class="fixed inset-0 z-30 hidden bg-slate-950/40 backdrop-blur-sm lg:hidden" data-sidebar-backdrop data-sidebar-close></div>

        <div class="flex min-h-screen min-w-0">
            <x-navigation.sidebar :active="$active" />

            <div class="flex min-w-0 flex-1 flex-col">
                <x-navigation.topbar :title="$title" />

                <main class="flex-1">
                    <div class="mx-auto w-full max-w-[1560px] px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
                        <div class="mb-6 flex flex-col gap-4 rounded-[var(--nc-radius-lg)] border border-white/70 bg-white/78 px-4 py-4 shadow-[var(--nc-shadow-xs)] backdrop-blur sm:px-5 lg:flex-row lg:items-end lg:justify-between">
                            <div class="min-w-0">
                                <x-navigation.breadcrumbs :items="$breadcrumbs ?: [['label' => $title]]" />
                                <h1 class="mt-2 text-balance text-2xl font-bold tracking-normal text-[var(--nc-text-strong)]">{{ $title }}</h1>
                            </div>
                            @isset($actions)
                                <div class="nc-action-row">{{ $actions }}</div>
                            @endisset
                        </div>

                        <div class="mb-5 space-y-3">
                            @if (session('status') || session('success'))
                                <x-ui.alert type="success">{{ session('status') ?: session('success') }}</x-ui.alert>
                            @endif

                            @if (session('error'))
                                <x-ui.alert type="error">{{ session('error') }}</x-ui.alert>
                            @endif

                            @if (isset($errors) && $errors->any())
                                <x-ui.alert type="error" title="Revise os campos destacados.">
                                    <ul class="list-inside list-disc">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.alert>
                            @endif
                        </div>

                        {{ $slot }}
                    </div>
                </main>

                <x-layouts.footer />
            </div>
        </div>
    </div>
</body>
</html>
