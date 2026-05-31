<?php

namespace App\Models\Security;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $fillable = ['name', 'label', 'slug', 'guard_name', 'module', 'action', 'scope', 'sort_order', 'description'];

    public function legacyRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permission')->withTimestamps();
    }

    public function legacyUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_permission')
            ->withPivot('allowed')
            ->withTimestamps();
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->label ?: str($this->name)->headline()->toString();
    }
}
