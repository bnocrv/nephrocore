<x-layouts.app title="Novo recall" active="inventory">
    <section class="space-y-4"><h1 class="text-xl font-bold">Novo recall</h1><form method="POST" action="{{ route('inventory.recalls.store') }}"><x-inventory-errors /> @include('pages.inventory.recalls.form')</form></section>
</x-layouts.app>
