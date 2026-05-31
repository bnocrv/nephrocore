<x-layouts.admin title="Novo usuario">
    <section class="rounded-lg border border-slate-200 bg-white p-6">
        <form method="POST" action="{{ route('admin.security.users.store') }}">
            @include('admin.security.users._form')
        </form>
    </section>
</x-layouts.admin>
