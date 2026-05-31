<x-ui.card>
    <div class="grid gap-4 md:grid-cols-2">
        <x-ui.input name="name" label="Nome" :value="old('name', $template->name)" required/>
        <x-ui.input name="code" label="Código" :value="old('code', $template->code)" required/>
        <x-ui.select name="checklist_type" label="Tipo">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('checklist_type', $template->checklist_type) === $type->value)>{{ $type->label() }}</option>@endforeach</x-ui.select>
        <x-ui.select name="context_type" label="Contexto">@foreach($contexts as $context)<option value="{{ $context->value }}" @selected(old('context_type', $template->context_type) === $context->value)>{{ $context->label() }}</option>@endforeach</x-ui.select>
        <x-ui.input name="sort_order" label="Ordem" type="number" :value="old('sort_order', $template->sort_order ?? 0)"/>
        <label class="mt-7 flex items-center gap-2 text-sm"><input type="checkbox" name="requires_signature" value="1" @checked(old('requires_signature', $template->requires_signature))> Exige assinatura</label>
        <div class="md:col-span-2"><x-ui.textarea name="description" label="Descrição">{{ old('description', $template->description) }}</x-ui.textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked(old('active', $template->active ?? true))> Ativo</label>
    </div>
</x-ui.card>
