<x-layouts.app title="Nova regra">
    @include('pages.scheduling.rules.form', ['action' => route('scheduling.rules.store'), 'method' => 'POST'])
</x-layouts.app>
