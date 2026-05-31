<x-layouts.app title="Editar regra">
    @include('pages.scheduling.rules.form', ['action' => route('scheduling.rules.update', $rule), 'method' => 'PUT'])
</x-layouts.app>
