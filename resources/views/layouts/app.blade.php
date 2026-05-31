{{-- Layout classico mantido para paginas futuras que prefiram @extends em vez de componentes Blade. --}}
<x-layouts.app :title="$title ?? 'Painel administrativo'" :breadcrumbs="$breadcrumbs ?? []" :active="$active ?? 'dashboard'">
    @yield('content')
</x-layouts.app>
