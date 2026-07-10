@php($isEdit = $organization->exists)

<form method="POST" action="{{ $isEdit ? route('administration.organizations.update', $organization) : route('administration.organizations.store') }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Dados da organização" padding="p-5">
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.input name="legal_name" label="Razão social" :value="old('legal_name', $organization->legal_name)" required />
            <x-ui.input name="trade_name" label="Nome fantasia" :value="old('trade_name', $organization->trade_name)" required />
            <x-ui.input name="document" label="Documento" :value="old('document', $organization->document)" required />
            <x-ui.input name="document_type" label="Tipo de documento" :value="old('document_type', $organization->document_type ?? 'cnpj')" required />
            <x-ui.input name="email" type="email" label="E-mail" :value="old('email', $organization->email)" />
            <x-ui.input name="phone" label="Telefone" :value="old('phone', $organization->phone)" />
            <x-ui.input name="website" type="url" label="Website" :value="old('website', $organization->website)" />
            <label class="flex items-center gap-2 pt-7 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="active" value="1" class="rounded border-slate-300" @checked(old('active', $organization->active ?? true))>
                Organização ativa
            </label>
        </div>
    </x-ui.card>

    <div class="flex gap-2">
        <x-ui.button icon="save">{{ $isEdit ? 'Salvar alterações' : 'Criar organização' }}</x-ui.button>
        <x-ui.button href="{{ route('administration.organizations.index') }}" variant="secondary">Cancelar</x-ui.button>
    </div>
</form>
