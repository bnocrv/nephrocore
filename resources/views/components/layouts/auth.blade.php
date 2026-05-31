@props([
    'title' => 'Acesso seguro',
    'subtitle' => 'Autenticação enterprise para operação clínica, administrativa e dialítica.',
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
<body class="min-h-screen bg-slate-950 text-slate-900 antialiased">
    <main class="grid min-h-screen lg:grid-cols-[1.05fr_.95fr]">
        <section class="relative hidden overflow-hidden bg-slate-950 px-10 py-12 text-white lg:flex lg:flex-col">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_10%,rgba(20,184,166,.22),transparent_28rem),radial-gradient(circle_at_80%_20%,rgba(37,99,235,.18),transparent_24rem)]"></div>
            <div class="relative flex-1">
                <a href="{{ route('login') }}" class="flex items-center gap-3">
                    <span class="flex size-12 items-center justify-center rounded-[var(--nc-radius-md)] bg-teal-400/15 text-teal-200 ring-1 ring-teal-300/20">
                        <x-ui.icon name="activity" size="24" />
                    </span>
                    <span>
                        <span class="block text-2xl font-bold">NephroCore</span>
                        <span class="block text-sm text-slate-400">Plataforma Enterprise para Gestão Nefrológica</span>
                    </span>
                </a>

                <div class="mt-16 max-w-2xl">
                    <x-ui.badge variant="primary" dot>Ambiente seguro</x-ui.badge>
                    <h1 class="mt-6 text-4xl font-bold tracking-normal">Operação médica com identidade, controle e rastreabilidade.</h1>
                    <p class="mt-5 text-base leading-8 text-slate-300">Acesso protegido para equipes clínicas, administrativas e operacionais em uma base preparada para LGPD, auditoria e RBAC.</p>
                </div>

                <div class="mt-10 grid max-w-2xl gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['Clinical', 'stethoscope'],
                        ['Dialysis', 'heart-pulse'],
                        ['Billing', 'receipt'],
                        ['Inventory', 'package'],
                        ['Analytics', 'bar-chart-3'],
                    ] as [$module, $icon])
                        <div class="rounded-[var(--nc-radius-md)] border border-white/10 bg-white/6 p-4">
                            <div class="flex items-center gap-3">
                                <x-ui.icon :name="$icon" size="18" class="text-teal-200" />
                                <span class="text-sm font-semibold">{{ $module }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="relative mt-10 grid gap-3 sm:grid-cols-3">
                <div class="rounded-[var(--nc-radius-md)] border border-white/10 bg-white/6 p-4">
                    <p class="text-xs text-slate-400">Sistema</p>
                    <p class="mt-1 text-sm font-bold">Online</p>
                </div>
                <div class="rounded-[var(--nc-radius-md)] border border-white/10 bg-white/6 p-4">
                    <p class="text-xs text-slate-400">Banco</p>
                    <p class="mt-1 text-sm font-bold">Conectado</p>
                </div>
                <div class="rounded-[var(--nc-radius-md)] border border-white/10 bg-white/6 p-4">
                    <p class="text-xs text-slate-400">Ambiente</p>
                    <p class="mt-1 text-sm font-bold">{{ strtoupper(app()->environment()) }}</p>
                </div>
            </div>
        </section>

        <section class="flex min-h-screen flex-col justify-center bg-[var(--nc-bg)] px-4 py-10 sm:px-6 lg:px-10">
            <div class="w-full max-w-md">
                <div class="mb-8 lg:hidden">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 items-center justify-center rounded-[var(--nc-radius-md)] bg-teal-50 text-teal-700">
                            <x-ui.icon name="activity" size="22" />
                        </span>
                        <div>
                            <p class="text-xl font-bold text-slate-950">NephroCore</p>
                            <p class="text-sm text-slate-500">Acesso enterprise</p>
                        </div>
                    </div>
                </div>

                <section class="nc-card p-7 shadow-[var(--nc-shadow-md)]">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-teal-700">Autenticação</p>
                        <h1 class="mt-2 text-2xl font-bold text-slate-950">{{ $title }}</h1>
                        <p class="mt-2 text-sm leading-6 text-slate-500">{{ $subtitle }}</p>
                    </div>

                    @if (session('status'))
                        <x-ui.alert type="success" class="mt-5">{{ session('status') }}</x-ui.alert>
                    @endif

                    @if (isset($errors) && $errors->any())
                        <x-ui.alert type="error" title="Não foi possível concluir a autenticação." class="mt-5">
                            {{ $errors->first() }}
                        </x-ui.alert>
                    @endif

                    <div class="mt-6">
                        {{ $slot }}
                    </div>
                </section>

                <x-layouts.footer class="mt-4" />
            </div>
        </section>
    </main>
</body>
</html>
