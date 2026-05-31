<x-layouts.app title="Novo item de estoque" active="inventory">@include('pages.inventory.items.form', ['action' => route('inventory.items.store'), 'method' => 'POST'])</x-layouts.app>
