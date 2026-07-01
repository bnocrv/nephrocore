<?php

namespace App\Services\Security;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SessionManagementService
{
    public function activeSessions(array $filters = []): Collection
    {
        $query = DB::table('sessions')
            ->leftJoin('users', 'users.id', '=', 'sessions.user_id')
            ->select([
                'sessions.id',
                'sessions.user_id',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity',
                'users.first_name',
                'users.last_name',
                'users.email',
                'users.role',
            ])
            ->orderByDesc('sessions.last_activity');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($query) use ($search): void {
                $query->where('users.first_name', 'like', "%{$search}%")
                    ->orWhere('users.last_name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%")
                    ->orWhere('sessions.ip_address', 'like', "%{$search}%");
            });
        }

        return $query->get()->map(fn ($session) => $this->hydrateSession($session));
    }

    public function countActiveSessions(): int
    {
        return DB::table('sessions')->count();
    }

    public function countUserSessions(User $user): int
    {
        return DB::table('sessions')->where('user_id', $user->id)->count();
    }

    public function forceLogout(User $target, ?string $exceptSessionId = null): int
    {
        $query = DB::table('sessions')->where('user_id', $target->id);

        if ($exceptSessionId) {
            $query->where('id', '!=', $exceptSessionId);
        }

        $sessionIds = $query->pluck('id');

        DB::table('sessions')->whereIn('id', $sessionIds)->delete();

        return $sessionIds->count();
    }

    public function destroySession(string $sessionId, ?string $exceptSessionId = null): bool
    {
        if ($exceptSessionId && hash_equals($exceptSessionId, $sessionId)) {
            return false;
        }

        return DB::table('sessions')->where('id', $sessionId)->delete() > 0;
    }

    private function hydrateSession(object $session): array
    {
        $lastActivity = CarbonImmutable::createFromTimestamp((int) $session->last_activity);
        $name = trim(($session->first_name ?? '').' '.($session->last_name ?? ''));

        return [
            'id' => $session->id,
            'short_id' => Str::limit($session->id, 12, ''),
            'user_id' => $session->user_id,
            'user_name' => $name ?: 'Sessao anonima',
            'email' => $session->email,
            'role' => $session->role,
            'ip_address' => $session->ip_address ?: 'Nao identificado',
            'user_agent' => $session->user_agent ?: 'Nao identificado',
            'last_activity' => $lastActivity,
            'duration' => $lastActivity->diffForHumans(parts: 2, short: true),
            'is_recent' => $lastActivity->gt(now()->subMinutes(15)),
        ];
    }
}
