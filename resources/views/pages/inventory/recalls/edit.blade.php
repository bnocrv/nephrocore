<x-layouts.app title="Editar recall" active="inventory">
    <section class="space-y-4"><h1 class="text-xl font-bold">Editar recall</h1><form method="POST" action="{{ route('inventory.recalls.update', $recall) }}">@method('PUT')<x-inventory-errors /> @include('pages.inventory.recalls.form')</form></section>
</x-layouts.app>
