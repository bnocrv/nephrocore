<x-layouts.app title="Novo protocolo de consumo" active="consumptions">
    <div class="nc-page-stack">
        <x-ui.page-intro
            icon="clipboard-list"
            title="Novo protocolo de consumo"
            description="Defina o protocolo e o primeiro item padrão para uso operacional."
        />

        <x-ui.card title="Dados do protocolo" subtitle="Você poderá complementar os itens depois de salvar.">
            <form method="POST" action="{{ route('consumptions.protocols.store') }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 lg:grid-cols-3">
                    <x-ui.input label="Nome" name="name" />
                    <x-ui.input label="Código" name="code" />
                    <x-ui.select label="Tipo" name="protocol_type">
                        <option value="hemodialysis_standard">HD padrão</option>
                        <option value="catheter_dressing">Curativo cateter</option>
                        <option value="avf_puncture">Punção FAV</option>
                        <option value="emergency_kit">Kit emergência</option>
                        <option value="custom">Personalizado</option>
                    </x-ui.select>
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <x-ui.select label="Item inicial" name="items[0][inventory_item_id]">
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input label="Quantidade padrão" name="items[0][default_quantity]" type="number" step="0.001" value="1" />
                    <x-ui.input label="Unidade" name="items[0][unit_of_measure]" value="un" />
                </div>

                <x-ui.textarea name="description" label="Descrição" placeholder="Detalhe a finalidade do protocolo." />
                <x-ui.button type="submit" icon="save">Salvar protocolo</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
