<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SystemSettingService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function get(string $key, mixed $default = null, ?string $group = null): mixed
    {
        if (! $this->tableExists()) {
            return $default;
        }

        $cacheKey = "settings.value.{$group}.{$key}";

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($key, $default, $group): mixed {
            $query = SystemSetting::query()->global()->byKey($key);

            if ($group) {
                $query->byGroup($group);
            }

            $setting = $query->first();

            if (! $setting || $setting->is_encrypted) {
                return $setting?->is_encrypted ? $setting->effectiveValue() : $default;
            }

            return $setting->effectiveValue() ?? $default;
        });
    }

    public function set(string $group, string $key, mixed $value, array $metadata = [], ?Request $request = null): SystemSetting
    {
        $setting = SystemSetting::query()->global()->byGroup($group)->byKey($key)->firstOrFail();
        $this->persistSetting($setting, $value, $metadata, $request);

        return $setting->refresh();
    }

    public function getGroup(string $group): Collection
    {
        if (! $this->tableExists()) {
            return collect();
        }

        return Cache::remember("settings.group.{$group}", now()->addMinutes(10), fn (): Collection => SystemSetting::query()
            ->global()
            ->byGroup($group)
            ->orderBy('label')
            ->get());
    }

    public function updateGroup(string $group, array $data, ?Request $request = null): Collection
    {
        $settings = SystemSetting::query()->global()->byGroup($group)->editable()->get();

        foreach ($settings as $setting) {
            if (! array_key_exists($setting->key, $data)) {
                if ($setting->type === 'boolean') {
                    $this->persistSetting($setting, false, ['group_update' => true], $request);
                }

                continue;
            }

            if ($setting->isSensitive() && blank($data[$setting->key])) {
                continue;
            }

            $this->persistSetting($setting, $data[$setting->key], ['group_update' => true], $request);
        }

        $this->clearSettingsCache();

        return $this->getGroup($group);
    }

    public function maskSensitiveValues(Collection $settings): Collection
    {
        return $settings->map(fn (SystemSetting $setting): SystemSetting => $setting->setAttribute('display_value', $setting->maskedValue()));
    }

    public function clearSettingsCache(): void
    {
        Cache::forget('settings.public');

        foreach (['branding', 'system', 'mail', 'security', 'integrations', 'operations', 'compliance', 'appearance'] as $group) {
            Cache::forget("settings.group.{$group}");
        }
    }

    public function exportPublicSettings(): array
    {
        if (! $this->tableExists()) {
            return [
                'system_name' => 'NephroCore',
                'system_subtitle' => 'Plataforma Enterprise para Gestão Nefrológica e Hemodiálise',
            ];
        }

        return Cache::remember('settings.public', now()->addMinutes(10), fn (): array => SystemSetting::query()
            ->public()
            ->where('is_encrypted', false)
            ->get()
            ->mapWithKeys(fn (SystemSetting $setting): array => [$setting->key => $setting->effectiveValue()])
            ->all());
    }

    public function uploadBrandAsset(string $key, string $path, Request $request): SystemSetting
    {
        $setting = $this->set('branding', $key, $path, ['asset_upload' => true], $request);

        $this->auditLogger->success('settings.branding_asset_uploaded', $setting, [
            'group' => 'branding',
            'key' => $key,
            'path' => $path,
        ], $request);

        return $setting;
    }

    private function persistSetting(SystemSetting $setting, mixed $value, array $metadata = [], ?Request $request = null): void
    {
        $old = $setting->isSensitive() ? $setting->maskedValue() : $setting->effectiveValue();
        $normalized = $this->normalizeValue($setting, $value);

        if ($setting->is_encrypted) {
            $setting->encrypted_value = $normalized !== null && $normalized !== ''
                ? Crypt::encryptString((string) $normalized)
                : null;
            $setting->value = null;
        } else {
            $setting->value = is_array($normalized) ? json_encode($normalized, JSON_UNESCAPED_UNICODE) : (string) $normalized;
        }

        $setting->updated_by = $request?->user()?->id;
        $setting->save();

        $this->clearSettingsCache();

        $this->auditLogger->forModel($setting, 'settings.updated', [
            'group' => $setting->group,
            'key' => $setting->key,
            'value' => $old,
        ], [
            'group' => $setting->group,
            'key' => $setting->key,
            'value' => $setting->isSensitive() ? '********' : $setting->effectiveValue(),
        ], $request);

        if ($setting->isSensitive() || in_array($setting->group, ['mail', 'security', 'integrations'], true)) {
            app(NotificationService::class)->notifyAdmins([
                'title' => 'Configuração sensível alterada',
                'message' => "A configuração {$setting->group}.{$setting->key} foi atualizada.",
                'category' => 'security',
                'severity' => $setting->isSensitive() ? 'warning' : 'info',
                'metadata' => ['group' => $setting->group, 'key' => $setting->key],
                'action_url' => route('administration.security.index'),
                'action_label' => 'Revisar segurança',
            ]);
        }
    }

    private function normalizeValue(SystemSetting $setting, mixed $value): mixed
    {
        return match ($setting->type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'decimal' => (float) $value,
            'json' => is_array($value) ? $value : json_decode((string) $value, true),
            default => is_string($value) ? trim($value) : $value,
        };
    }

    private function tableExists(): bool
    {
        try {
            return Schema::hasTable('system_settings');
        } catch (\Throwable) {
            return false;
        }
    }
}
