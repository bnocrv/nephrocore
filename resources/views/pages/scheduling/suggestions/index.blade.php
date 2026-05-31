<x-layouts.app title="Sugestões de agenda">
    <div class="space-y-4"><h1 class="text-2xl font-bold">Sugestões geradas</h1>@foreach($suggestions as $suggestion)<x-scheduling.suggestion-card :suggestion="$suggestion" />@endforeach {{ $suggestions->links() }}</div>
</x-layouts.app>
