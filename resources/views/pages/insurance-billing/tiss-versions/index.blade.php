<x-layouts.app title="Versões TISS" active="insurance-billing">
    @foreach ($versions as $version)
        <p class="mb-2 rounded border bg-white p-4">{{ $version->code }} · {{ $version->description }}</p>
    @endforeach
</x-layouts.app>
