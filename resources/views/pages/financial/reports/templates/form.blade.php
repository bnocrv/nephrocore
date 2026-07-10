<x-ui.card title="Dados do template">
    <form method="post" action="{{ $action }}" class="space-y-4">
        @csrf
        @if ($method === 'put')
            @method('put')
        @endif

        <x-ui.input label="Nome" name="name" :value="$template?->name" required />
        <x-ui.input label="Código" name="code" :value="$template?->code" required />

        <x-ui.select label="Tipo" name="report_type">
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected($template?->report_type === $type)>{{ $type->label() }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.textarea name="description" label="Descrição">{{ old('description', $template?->description) }}</x-ui.textarea>
        <x-ui.button type="submit" icon="save">Salvar template</x-ui.button>
    </form>
</x-ui.card>
