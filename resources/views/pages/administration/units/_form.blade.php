@php($isEdit = $unit->exists)

<form method="POST" action="{{ $isEdit ? route('administration.units.update', $unit) : route('administration.units.store') }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Dados da unidade" padding="p-5">
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.select name="organization_id" label="Organização" required>
                @foreach ($organizations as $organization)
                    <option value="{{ $organization->id }}" @selected((int)old('organization_id', $unit->organization_id) === $organization->id)>{{ $organization->trade_name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="clinic_id" label="Clínica" required>
                @foreach ($clinics as $clinic)
                    <option value="{{ $clinic->id }}" @selected((int)old('clinic_id', $unit->clinic_id) === $clinic->id)>{{ $clinic->trade_name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="name" label="Nome" :value="old('name', $unit->name)" required />
            <x-ui.input name="code" label="Código" :value="old('code', $unit->code)" required />
            <x-ui.input name="document" label="Documento" :value="old('document', $unit->document)" required />
            <x-ui.input name="cnes" label="CNES" :value="old('cnes', $unit->cnes)" />
            <x-ui.select name="type" label="Tipo" required>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type', $unit->type) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="timezone" label="Timezone" :value="old('timezone', $unit->timezone ?? config('app.timezone'))" required />
            <x-ui.input name="email" type="email" label="E-mail" :value="old('email', $unit->email)" />
            <x-ui.input name="phone" label="Telefone" :value="old('phone', $unit->phone)" />
            <x-ui.input name="address_zipcode" label="CEP" :value="old('address_zipcode', $unit->address_zipcode)" />
            <x-ui.input name="address_street" label="Logradouro" :value="old('address_street', $unit->address_street)" />
            <x-ui.input name="address_number" label="Número" :value="old('address_number', $unit->address_number)" />
            <x-ui.input name="address_complement" label="Complemento" :value="old('address_complement', $unit->address_complement)" />
            <x-ui.input name="address_district" label="Bairro" :value="old('address_district', $unit->address_district)" />
            <x-ui.input name="address_city" label="Cidade" :value="old('address_city', $unit->address_city)" />
            <x-ui.input name="address_state" label="UF" :value="old('address_state', $unit->address_state)" maxlength="2" />
            <x-ui.input name="address_country" label="País" :value="old('address_country', $unit->address_country ?? 'BR')" maxlength="2" />
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="active" value="1" class="rounded border-slate-300" @checked(old('active', $unit->active ?? true))> Unidade ativa</label>
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_main" value="1" class="rounded border-slate-300" @checked(old('is_main', $unit->is_main ?? false))> Unidade principal da clínica</label>
        </div>
    </x-ui.card>

    <div class="flex gap-2"><x-ui.button icon="save">{{ $isEdit ? 'Salvar alterações' : 'Criar unidade' }}</x-ui.button><x-ui.button href="{{ route('administration.units.index') }}" variant="secondary">Cancelar</x-ui.button></div>
</form>

@if ($isEdit)
    <x-ui.card title="Usuários vinculados" padding="p-5">
        <form method="POST" action="{{ route('administration.units.users.store', $unit) }}" class="mb-5 grid gap-4 md:grid-cols-[1fr_180px_140px_auto] md:items-end">
            @csrf
            <x-ui.select name="user_id" label="Usuário">
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->full_name }} · {{ $user->email }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="role_context" label="Contexto" placeholder="ex.: enfermagem" />
            <label class="flex items-center gap-2 pb-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_default" value="1" class="rounded border-slate-300"> Padrão</label>
            <x-ui.button icon="user-plus">Vincular</x-ui.button>
        </form>

        <x-ui.table :columns="['Usuário', 'Contexto', 'Padrão', 'Status', 'Ações']">
            @forelse ($unit->users as $linkedUser)
                <tr>
                    <td class="px-5 py-4"><div class="font-semibold text-slate-950">{{ $linkedUser->full_name }}</div><div class="text-xs text-slate-500">{{ $linkedUser->email }}</div></td>
                    <td class="px-5 py-4 text-slate-600">{{ $linkedUser->pivot->role_context ?: 'Sem contexto' }}</td>
                    <td class="px-5 py-4"><x-ui.badge :variant="$linkedUser->pivot->is_default ? 'success' : 'neutral'">{{ $linkedUser->pivot->is_default ? 'Sim' : 'Não' }}</x-ui.badge></td>
                    <td class="px-5 py-4"><x-ui.badge :variant="$linkedUser->pivot->active ? 'success' : 'danger'" dot>{{ $linkedUser->pivot->active ? 'Ativo' : 'Inativo' }}</x-ui.badge></td>
                    <td class="px-5 py-4">
                        <form method="POST" action="{{ route('administration.units.users.destroy', [$unit, $linkedUser]) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button variant="danger" size="sm" icon="trash">Remover</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10"><x-ui.empty-state icon="users" title="Nenhum usuário vinculado" description="Vincule usuários para liberar contexto operacional por unidade." /></td></tr>
            @endforelse
        </x-ui.table>
    </x-ui.card>
@endif
