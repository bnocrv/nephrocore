<x-layouts.app title="Editar APAC" active="sus">
    <div class="grid gap-5 lg:grid-cols-[minmax(0,0.75fr)_minmax(0,1fr)]">
        <x-ui.page-intro
            icon="file-text"
            title="Editar APAC"
            description="Atualize os identificadores da autorização mantendo o histórico operacional."
        />

        <x-ui.card title="Identificação da APAC">
            <form method="post" action="{{ route('sus.apacs.update', $apac) }}" class="space-y-4">
                @csrf
                @method('put')

                <x-ui.input label="Número APAC" name="apac_number" :value="$apac->apac_number" />
                <x-ui.input label="Autorização" name="authorization_number" :value="$apac->authorization_number" />

                <x-ui.button type="submit" icon="save">Atualizar</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
