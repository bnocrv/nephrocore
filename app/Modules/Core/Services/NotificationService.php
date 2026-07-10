<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\CurrentUnitService;
use App\Modules\Administration\Services\SystemSettingService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Enums\NotificationCategory;
use App\Modules\Core\Enums\NotificationSeverity;
use App\Modules\Core\Models\NotificationPreference;
use App\Notifications\AdministrativeActionNotification;
use App\Notifications\ClinicalPreparedAlertNotification;
use App\Notifications\ComplianceAlertNotification;
use App\Notifications\OperationalAlertNotification;
use App\Notifications\SecurityAlertNotification;
use App\Notifications\SystemNotification;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly SystemSettingService $settings,
        private readonly CurrentUnitService $currentUnitService,
    ) {}

    public function notifyUser(User $user, array $payload): ?DatabaseNotification
    {
        if (! $this->notificationsReady() || ! $this->shouldReceive($user, $payload)) {
            return null;
        }

        $payload = $this->normalizePayload($payload);
        $channels = $this->channelsFor($user, $payload);

        if ($channels === []) {
            return null;
        }

        if (! Cache::add($this->dedupeKey($user, $payload), true, now()->addMinutes(5))) {
            return null;
        }

        if (in_array('mail', $channels, true)) {
            $this->configureMail();
        }

        try {
            if (in_array('database', $channels, true)) {
                $user->notifyNow($this->makeNotification($payload, ['database']));
            }

            if (in_array('mail', $channels, true)) {
                $user->notify($this->makeNotification($payload, ['mail']));
            }
        } catch (\Throwable $exception) {
            $this->auditLogger->failed('notifications.email_failed', $user, [
                'category' => $payload['category'],
                'severity' => $payload['severity'],
                'message' => $exception->getMessage(),
            ]);

            if (! in_array('database', $channels, true)) {
                $user->notifyNow($this->makeNotification($payload, ['database']));
            }
        }

        if ($this->isAuditable($payload)) {
            $this->auditLogger->success($this->auditEvent($payload), $user, [
                'category' => $payload['category'],
                'severity' => $payload['severity'],
                'unit_id' => $payload['unit_id'],
            ]);
        }

        return $user->notifications()->latest()->first();
    }

    public function notifyRole(string $role, array $payload): int
    {
        return $this->notifyUsers(User::query()->active()->role($role)->get(), $payload);
    }

    public function notifyPermission(string $permission, array $payload): int
    {
        $users = User::query()->active()->get()->filter(fn (User $user): bool => $user->hasPermission($permission));

        return $this->notifyUsers($users, $payload + ['required_permission' => $permission]);
    }

    public function notifyUnit(Unit $unit, array $payload): int
    {
        return $this->notifyUsers($unit->users()->wherePivot('active', true)->where('users.active', true)->get(), $payload + ['unit_id' => $unit->id]);
    }

    public function notifyAdmins(array $payload): int
    {
        return $this->notifyUsers(User::query()->active()->whereIn('role', ['administrator', 'master'])->get(), $payload);
    }

    public function notifyMasters(array $payload): int
    {
        return $this->notifyRole('master', $payload);
    }

    public function markAsRead(User $user, string $notificationId): bool
    {
        $notification = $user->notifications()->whereKey($notificationId)->first();

        if (! $notification) {
            return false;
        }

        $notification->markAsRead();

        return true;
    }

    public function markAllAsRead(User $user): int
    {
        $count = $user->unreadNotifications()->count();
        $user->unreadNotifications->markAsRead();

        if ($count > 0) {
            $this->auditLogger->success('notifications.marked_all_read', $user, ['count' => $count]);
        }

        return $count;
    }

    public function unreadCount(User $user): int
    {
        return $this->notificationsReady() ? $user->unreadNotifications()->count() : 0;
    }

    public function recent(User $user, int $limit = 6): Collection
    {
        if (! $this->notificationsReady()) {
            return collect();
        }

        return $user->notifications()->latest()->limit($limit)->get();
    }

    public function paginated(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = $user->notifications()->latest();

        $query->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('data->category', $category));
        $query->when($filters['severity'] ?? null, fn ($query, string $severity) => $query->where('data->severity', $severity));
        $query->when(($filters['status'] ?? null) === 'unread', fn ($query) => $query->whereNull('read_at'));
        $query->when(($filters['status'] ?? null) === 'read', fn ($query) => $query->whereNotNull('read_at'));
        $query->when($filters['search'] ?? null, function ($query, string $search): void {
            $query->where(function ($query) use ($search): void {
                $query->where('data->title', 'like', "%{$search}%")
                    ->orWhere('data->message', 'like', "%{$search}%");
            });
        });

        return $query->paginate(12)->withQueryString();
    }

    public function preferences(User $user): Collection
    {
        return collect(NotificationCategory::cases())->map(function (NotificationCategory $category) use ($user): array {
            $preference = NotificationPreference::query()->firstOrCreate([
                'user_id' => $user->id,
                'category' => $category->value,
                'channel' => 'database',
            ], [
                'enabled' => true,
                'database_enabled' => true,
                'email_enabled' => false,
                'toast_enabled' => true,
            ]);

            return [
                'category' => $category->value,
                'label' => $category->label(),
                'locked' => $category === NotificationCategory::Security,
                'enabled' => $preference->enabled,
                'database_enabled' => $preference->database_enabled,
                'email_enabled' => $preference->email_enabled,
                'toast_enabled' => $preference->toast_enabled,
            ];
        });
    }

    public function updatePreferences(User $user, array $data): Collection
    {
        foreach (($data['preferences'] ?? []) as $category => $values) {
            $isSecurity = $category === NotificationCategory::Security->value;

            NotificationPreference::query()->updateOrCreate([
                'user_id' => $user->id,
                'category' => $category,
                'channel' => 'database',
            ], [
                'enabled' => $isSecurity ? true : (bool) ($values['enabled'] ?? false),
                'database_enabled' => $isSecurity ? true : (bool) ($values['database_enabled'] ?? false),
                'email_enabled' => (bool) ($values['email_enabled'] ?? false),
                'toast_enabled' => $isSecurity ? true : (bool) ($values['toast_enabled'] ?? false),
                'metadata' => ['updated_by_user' => true],
            ]);
        }

        $this->auditLogger->success('notifications.preferences_updated', $user, [
            'categories' => array_keys($data['preferences'] ?? []),
        ]);

        return $this->preferences($user);
    }

    public function operationalAlerts(User $user): Collection
    {
        return collect([
            ['category' => 'system', 'severity' => app()->environment('local') ? 'warning' : 'success', 'title' => 'Ambiente '.strtoupper(app()->environment()), 'description' => app()->environment('local') ? 'Ambiente local ativo; valide variáveis antes de produção.' : 'Ambiente operacional fora de local.', 'permission' => 'dashboard.view', 'icon' => 'shield-check'],
            ['category' => 'system', 'severity' => $this->smtpConfigured() ? 'success' : 'warning', 'title' => $this->smtpConfigured() ? 'SMTP configurado' : 'SMTP pendente', 'description' => $this->smtpConfigured() ? 'Envio de email ativo nas configurações globais.' : 'Emails usarão log/local até SMTP ser configurado.', 'permission' => 'settings.manage', 'icon' => 'mail'],
            ['category' => 'system', 'severity' => config('queue.default') === 'database' ? 'success' : 'info', 'title' => 'Fila '.config('queue.default'), 'description' => 'Canal de processamento configurado para notificações e jobs.', 'permission' => 'dashboard.view', 'icon' => 'layers'],
            ['category' => 'security', 'severity' => session('current_unit_id') ? 'success' : 'warning', 'title' => session('current_unit_id') ? 'Unidade ativa definida' : 'Unidade ativa não definida', 'description' => session('current_unit_id') ? 'Contexto multiunidade disponível na sessão.' : 'Defina uma unidade para operações com escopo local.', 'permission' => 'units.switch', 'icon' => 'building-2'],
        ])->filter(fn (array $alert): bool => $user->hasPermission($alert['permission']))->values();
    }

    public function smtpConfigured(): bool
    {
        return filled($this->settings->get('mail_host')) && filled($this->settings->get('mail_from_address'));
    }

    public function countsBySeverity(User $user): Collection
    {
        return $user->notifications()
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.severity')) as severity, count(*) as total")
            ->groupBy('severity')
            ->pluck('total', 'severity');
    }

    private function notifyUsers(Collection|EloquentCollection $users, array $payload): int
    {
        return $users->unique('id')->sum(fn (User $user): int => $this->notifyUser($user, $payload) ? 1 : 0);
    }

    private function shouldReceive(User $user, array $payload): bool
    {
        $permission = $payload['required_permission'] ?? null;

        if ($permission && ! $user->hasPermission($permission)) {
            return false;
        }

        if (($payload['category'] ?? null) === NotificationCategory::Clinical->value && ! $user->hasPermission('notifications.clinical.view')) {
            return false;
        }

        if (($payload['category'] ?? null) === NotificationCategory::Security->value && ! $user->hasPermission('notifications.security.view') && ! $user->hasPermission('security.view')) {
            return $user->isMaster();
        }

        $unitId = $payload['unit_id'] ?? null;
        $sessionUnitId = session('current_unit_id');

        if ($unitId && (int) $sessionUnitId === (int) $unitId) {
            return true;
        }

        $currentUnit = $this->currentUnitService->current($user);

        if (! $unitId || $user->isMaster() || (int) $currentUnit?->id === (int) $unitId) {
            return true;
        }

        try {
            if (! Schema::hasTable('unit_user') || ! Schema::hasColumn('units', 'active')) {
                return (int) $sessionUnitId === (int) $unitId || ! $sessionUnitId;
            }

            return Schema::hasTable('unit_user')
                && Schema::hasColumn('units', 'active')
                && $user->activeUnits()->where('units.id', $unitId)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    private function channelsFor(User $user, array $payload): array
    {
        $preference = NotificationPreference::query()->where('user_id', $user->id)->where('category', $payload['category'])->first();
        $criticalSecurity = $payload['category'] === 'security' && $payload['severity'] === 'critical';

        if (! $criticalSecurity && $preference && ! $preference->enabled) {
            return [];
        }

        $database = $criticalSecurity || ($preference?->database_enabled ?? true);
        $mail = ($payload['mail'] ?? false) && ($criticalSecurity || ($preference?->email_enabled ?? false));

        return array_values(array_filter([
            $database ? 'database' : null,
            $mail ? 'mail' : null,
        ]));
    }

    private function normalizePayload(array $payload): array
    {
        $category = $payload['category'] ?? NotificationCategory::System->value;
        $severity = $payload['severity'] ?? NotificationSeverity::Info->value;

        return [
            'title' => (string) ($payload['title'] ?? 'Notificação'),
            'message' => (string) ($payload['message'] ?? ''),
            'category' => $category instanceof \BackedEnum ? $category->value : (string) $category,
            'severity' => $severity instanceof \BackedEnum ? $severity->value : (string) $severity,
            'action_url' => $payload['action_url'] ?? null,
            'action_label' => $payload['action_label'] ?? null,
            'metadata' => $payload['metadata'] ?? [],
            'unit_id' => $payload['unit_id'] ?? session('current_unit_id'),
            'created_context' => $payload['created_context'] ?? ['source' => app()->runningInConsole() ? 'cli' : 'web', 'environment' => app()->environment()],
            'mail' => (bool) ($payload['mail'] ?? false),
        ];
    }

    private function makeNotification(array $payload, array $channels): SystemNotification
    {
        return match ($payload['category']) {
            'security' => new SecurityAlertNotification($payload, $channels),
            'administration' => new AdministrativeActionNotification($payload, $channels),
            'compliance' => new ComplianceAlertNotification($payload, $channels),
            'clinical' => new ClinicalPreparedAlertNotification($payload, $channels),
            'dialysis', 'billing', 'inventory', 'financial' => new OperationalAlertNotification($payload, $channels),
            default => new SystemNotification($payload, $channels),
        };
    }

    private function configureMail(): void
    {
        if (! $this->smtpConfigured()) {
            Config::set('mail.default', 'log');

            return;
        }

        Config::set('mail.default', $this->settings->get('mail_mailer', 'smtp'));
        Config::set('mail.mailers.smtp.host', $this->settings->get('mail_host'));
        Config::set('mail.mailers.smtp.port', (int) $this->settings->get('mail_port', 587));
        Config::set('mail.mailers.smtp.username', $this->settings->get('mail_username'));
        Config::set('mail.mailers.smtp.password', $this->settings->get('mail_password'));
        Config::set('mail.from.address', $this->settings->get('mail_from_address', config('mail.from.address')));
        Config::set('mail.from.name', $this->settings->get('mail_from_name', 'NephroCore'));
    }

    private function dedupeKey(User $user, array $payload): string
    {
        return 'notifications.dedupe.'.sha1($user->id.'|'.$payload['category'].'|'.$payload['severity'].'|'.$payload['title'].'|'.$payload['unit_id']);
    }

    private function isAuditable(array $payload): bool
    {
        return in_array($payload['category'], ['security', 'administration', 'compliance'], true) || $payload['severity'] === 'critical';
    }

    private function auditEvent(array $payload): string
    {
        return $payload['category'] === 'security' ? 'notifications.security_generated' : 'notifications.sent';
    }

    private function notificationsReady(): bool
    {
        try {
            return Schema::hasTable('notifications');
        } catch (\Throwable) {
            return false;
        }
    }
}
