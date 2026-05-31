<x-layouts.app title="Editar item de estoque" active="inventory">@include('pages.inventory.items.form', ['action' => route('inventory.items.update',$item), 'method' => 'PUT'])</x-layouts.app>
