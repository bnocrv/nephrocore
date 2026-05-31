<?php

namespace App\Modules\Compliance\Concerns;

use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Support\AuditSanitizer;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function ($model): void {
            app(AuditLogger::class)->forModel($model, class_basename($model).'.created', [], self::auditValues($model->getAttributes()));
        });

        static::updated(function ($model): void {
            $changes = collect($model->getChanges())->except(['updated_at'])->all();

            if ($changes === []) {
                return;
            }

            $oldValues = collect($changes)
                ->mapWithKeys(fn ($value, string $key): array => [$key => $model->getOriginal($key)])
                ->all();

            app(AuditLogger::class)->forModel($model, class_basename($model).'.updated', self::auditValues($oldValues), self::auditValues($changes));
        });

        static::deleted(function ($model): void {
            app(AuditLogger::class)->forModel($model, class_basename($model).'.deleted', self::auditValues($model->getOriginal()), []);
        });
    }

    protected static function auditValues(array $values): array
    {
        return AuditSanitizer::clean(collect($values)->except([
            'password',
            'remember_token',
        ])->all());
    }
}
