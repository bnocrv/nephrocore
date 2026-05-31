@csrf

<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label class="text-sm font-medium text-slate-700" for="first_name">Nome</label>
        <input id="first_name" name="first_name" value="{{ old('first_name', $user->first_name ?? '') }}" required
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
        @error('first_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="last_name">Sobrenome</label>
        <input id="last_name" name="last_name" value="{{ old('last_name', $user->last_name ?? '') }}" required
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
        @error('last_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="role">Perfil</label>
        <select id="role" name="role" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
            @foreach ($roles as $role)
                <option value="{{ $role->slug }}" @selected(old('role', $user->role ?? 'receptionist') === $role->slug)>{{ $role->name }}</option>
            @endforeach
        </select>
        @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="password">Senha</label>
        <input id="password" name="password" type="password" @if (! isset($user)) required @endif
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="password_confirmation">Confirmar senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" @if (! isset($user)) required @endif
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="cpf">CPF</label>
        <input id="cpf" name="cpf" value="{{ old('cpf', $user->cpf ?? '') }}"
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
        @error('cpf') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="phone">Telefone</label>
        <input id="phone" name="phone" value="{{ old('phone', $user->phone ?? '') }}"
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
    </div>

    <div>
        <label class="text-sm font-medium text-slate-700" for="birth_date">Data de nascimento</label>
        <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', isset($user) && $user->birth_date ? $user->birth_date->format('Y-m-d') : '') }}"
               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100">
    </div>
</div>

<div class="mt-5 flex flex-wrap gap-4">
    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-teal-600" @checked(old('is_active', $user->is_active ?? true))>
        Usuario ativo
    </label>
    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="must_change_password" value="1" class="rounded border-slate-300 text-teal-600" @checked(old('must_change_password', $user->must_change_password ?? true))>
        Exigir troca de senha
    </label>
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('admin.security.users.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancelar</a>
    <button class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">Salvar</button>
</div>
