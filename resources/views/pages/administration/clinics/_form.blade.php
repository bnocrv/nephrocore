@php($isEdit = $clinic->exists)

<form method="POST" action="{{ $isEdit ? route('administration.clinics.update', $clinic) : route('administration.clinics.store') }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Dados da clínica" padding="p-5">
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.select name="organization_id" label="Organização" required>
                @foreach ($organizations as $organization)
                    <option value="{{ $organization->id }}" @selected((int)old('organization_id', $clinic->organization_id) === $organization->id)>{{ $organization->trade_name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="legal_name" label="Razão social" :value="old('legal_name', $clinic->legal_name)" required />
            <x-ui.input name="trade_name" label="Nome fantasia" :value="old('trade_name', $clinic->trade_name)" required />
            <x-ui.input name="document" label="Documento" :value="old('document', $clinic->document)" required />
            <x-ui.input name="cnes" label="CNES" :value="old('cnes', $clinic->cnes)" />
            <x-ui.input name="state_registration" label="Inscrição estadual" :value="old('state_registration', $clinic->state_registration)" />
            <x-ui.input name="municipal_registration" label="Inscrição municipal" :value="old('municipal_registration', $clinic->municipal_registration)" />
            <x-ui.input name="email" type="email" label="E-mail" :value="old('email', $clinic->email)" />
            <x-ui.input name="phone" label="Telefone" :value="old('phone', $clinic->phone)" />
            <label class="flex items-center gap-2 pt-7 text-sm font-semibold text-slate-700"><input type="checkbox" name="active" value="1" class="rounded border-slate-300" @checked(old('active', $clinic->active ?? true))> Clínica ativa</label>
        </div>
    </x-ui.card>

    <div class="flex gap-2"><x-ui.button icon="save">{{ $isEdit ? 'Salvar alterações' : 'Criar clínica' }}</x-ui.button><x-ui.button href="{{ route('administration.clinics.index') }}" variant="secondary">Cancelar</x-ui.button></div>
</form>
