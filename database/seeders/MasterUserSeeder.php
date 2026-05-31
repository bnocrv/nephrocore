<?php

namespace Database\Seeders;

use App\Models\Security\Role;
use App\Models\User;
use App\Shared\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MasterUserSeeder extends Seeder
{
    public function run(): void
    {
        $fullName = config('nephrocore.master.name', env('MASTER_USER_NAME', 'NephroCore Master'));
        $parts = preg_split('/\s+/', trim($fullName), 2);

        $master = User::firstOrNew(['email' => config('nephrocore.master.email', env('MASTER_USER_EMAIL', 'master@nephrocore.local'))]);

        $attributes = [
            'uuid' => $master->uuid ?: (string) Str::uuid(),
            'first_name' => $master->first_name ?: ($parts[0] ?: 'NephroCore'),
            'last_name' => $master->last_name ?: ($parts[1] ?? 'Master'),
            'role' => UserRole::Master->value,
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => $master->password_changed_at ?: now(),
            'two_factor_enabled' => (bool) $master->two_factor_enabled,
            'timezone' => $master->timezone ?: 'America/Sao_Paulo',
            'locale' => $master->locale ?: 'pt_BR',
        ];

        if (! $master->exists) {
            $attributes['password'] = Hash::make(env('MASTER_USER_PASSWORD', 'ChangeMe123!'));
        }

        $master->forceFill($attributes)->save();

        $masterRole = Role::query()->where('slug', UserRole::Master->value)->first();

        if ($masterRole) {
            $master->syncRoles([$masterRole->name]);
            $master->legacyRoles()->syncWithoutDetaching([$masterRole->id]);
        }
    }
}
