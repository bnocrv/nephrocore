<?php

namespace App\Modules\Clinical\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class PatientPortalAccount extends Authenticatable
{
    use Auditable, BelongsToUnit, Notifiable, SoftDeletes;

    protected $fillable = [
        'uuid', 'patient_id', 'unit_id', 'email', 'password', 'active', 'email_verified_at',
        'last_login_at', 'last_login_ip', 'invitation_token', 'invitation_sent_at',
        'invitation_accepted_at', 'password_changed_at', 'terms_accepted_at',
        'privacy_policy_accepted_at', 'metadata',
    ];

    protected $hidden = ['password', 'remember_token', 'invitation_token'];

    protected static function booted(): void
    {
        static::creating(fn (self $account) => $account->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'invitation_sent_at' => 'datetime',
            'invitation_accepted_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_policy_accepted_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function isActive(): bool
    {
        return (bool) $this->active && $this->deleted_at === null;
    }

    public function hasAcceptedTerms(): bool
    {
        return $this->terms_accepted_at !== null && $this->privacy_policy_accepted_at !== null;
    }

    public function markLogin(?string $ip = null): void
    {
        $this->forceFill(['last_login_at' => now(), 'last_login_ip' => $ip])->save();
    }

    public function markInvitationAccepted(): void
    {
        $this->forceFill([
            'active' => true,
            'email_verified_at' => now(),
            'invitation_accepted_at' => now(),
            'invitation_token' => null,
            'password_changed_at' => now(),
            'terms_accepted_at' => $this->terms_accepted_at ?: now(),
            'privacy_policy_accepted_at' => $this->privacy_policy_accepted_at ?: now(),
        ])->save();
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->patient?->display_name ?? $this->email);
    }
}
