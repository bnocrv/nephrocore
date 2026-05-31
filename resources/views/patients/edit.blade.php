<x-layouts.admin title="Editar paciente">
    <x-ui.card>
        <form method="POST" action="{{ route('admin.base.patients.update', $patient) }}" enctype="multipart/form-data">
            @include('patients.partials.form')
        </form>
    </x-ui.card>
</x-layouts.admin>
