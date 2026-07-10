<x-layouts.app title="Configurações" active="administration" :breadcrumbs="[['label'=>'Administração'],['label'=>'Configurações']]">
    <div class="space-y-6">
        <x-ui.card padding="p-5">
            <div class="flex flex-wrap gap-2">
                @foreach ($groups as $availableGroup)
                    <x-ui.button href="{{ route('administration.settings.index', ['group' => $availableGroup->value]) }}" variant="{{ $group === $availableGroup ? 'primary' : 'secondary' }}" size="sm">
                        {{ $availableGroup->label() }}
                    </x-ui.button>
                @endforeach
            </div>
        </x-ui.card>

        <form method="POST" action="{{ route('administration.settings.update', ['group' => $group->value]) }}" class="space-y-6">
            @csrf
            @method('PUT')
            <x-ui.card :title="$group->label()" padding="p-5">
                <div class="mb-5 text-sm text-slate-500">{{ $group->description() }}</div>
                <div class="grid gap-4 lg:grid-cols-2">
                    @forelse ($settings as $setting)
                        <div>
                            @if ($setting->type === 'boolean')
                                <label class="flex items-center gap-2 rounded border border-slate-200 bg-white p-3 text-sm font-semibold text-slate-700">
                                    <input type="checkbox" name="settings[{{ $setting->key }}]" value="1" class="rounded border-slate-300" @checked((bool)$setting->effectiveValue())>
                                    {{ $setting->label }}
                                </label>
                            @elseif ($setting->type === 'textarea' || $setting->type === 'json')
                                <x-ui.textarea name="settings[{{ $setting->key }}]" label="{{ $setting->label }}" hint="{{ $setting->description }}">{{ old("settings.{$setting->key}", $setting->display_value ?? $setting->maskedValue()) }}</x-ui.textarea>
                            @elseif ($setting->type === 'select' && is_array($setting->options))
                                <x-ui.select name="settings[{{ $setting->key }}]" label="{{ $setting->label }}" hint="{{ $setting->description }}">
                                    @foreach ($setting->options as $value => $label)
                                        <option value="{{ $value }}" @selected((string)old("settings.{$setting->key}", $setting->effectiveValue()) === (string)$value)>{{ $label }}</option>
                                    @endforeach
                                </x-ui.select>
                            @else
                                <x-ui.input type="{{ in_array($setting->type, ['email', 'url', 'color', 'password'], true) ? $setting->type : 'text' }}" name="settings[{{ $setting->key }}]" label="{{ $setting->label }}" :value="old('settings.'.$setting->key, $setting->display_value ?? $setting->maskedValue())" :hint="$setting->description" />
                            @endif
                        </div>
                    @empty
                        <x-ui.empty-state icon="settings" title="Grupo sem configurações" description="Execute os seeders de configurações para popular este grupo." />
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.button icon="save">Salvar configurações</x-ui.button>
        </form>
    </div>
</x-layouts.app>
