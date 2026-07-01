<x-layouts.admin :title="$title">
    <x-ui.card>
        <form method="POST" action="{{ $record->exists ? route($routeName.'.update', $record) : route($routeName.'.store') }}">
            @csrf
            @if ($record->exists)
                @method('PUT')
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($fields as $field)
                    @php
                        $name = $field['name'];
                        $type = $field['type'] ?? 'text';
                        $value = old($name, data_get($record, $name));
                        if ($value instanceof \Illuminate\Support\Carbon) {
                            $value = $value->format('Y-m-d');
                        }
                    @endphp

                    @if ($type === 'select')
                        <x-ui.select :name="$name" :label="$field['label']">
                            <option value="">Selecione</option>
                            @foreach (($options[$field['options']] ?? []) as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                            @endforeach
                        </x-ui.select>
                    @else
                        <x-ui.input :name="$name" :label="$field['label']" :type="$type" :value="$value" :required="$field['required'] ?? false" />
                    @endif
                @endforeach
            </div>

            <div class="mt-5">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-cyan-700" @checked(old('is_active', $record->exists ? $record->is_active : true))>
                    Cadastro ativo
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" :href="route($routeName.'.index')">Cancelar</x-ui.button>
                <x-ui.button>Salvar</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.admin>
