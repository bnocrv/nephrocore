<x-layouts.admin title="Novo paciente">
    <x-ui.card>
        <form method="POST" action="{{ route('admin.base.patients.store') }}" enctype="multipart/form-data">
            @include('patients.partials.form')
        </form>
    </x-ui.card>
</x-layouts.admin>
