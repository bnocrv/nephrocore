<?php

namespace App\Services\Base;

use App\Services\Audit\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaseRegistryService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function create(string $modelClass, array $data, Request $request, string $auditPrefix): Model
    {
        return DB::transaction(function () use ($modelClass, $data, $request, $auditPrefix): Model {
            $model = $modelClass::create($this->normalizeData($data));

            $this->auditLogService->record("{$auditPrefix}.created", $model, [], $model->toArray(), $request);

            return $model;
        });
    }

    public function update(Model $model, array $data, Request $request, string $auditPrefix): Model
    {
        return DB::transaction(function () use ($model, $data, $request, $auditPrefix): Model {
            $oldValues = $model->getOriginal();

            $model->fill($this->normalizeData($data))->save();

            $this->auditLogService->record("{$auditPrefix}.updated", $model, $oldValues, $model->fresh()->toArray(), $request);

            return $model;
        });
    }

    public function delete(Model $model, Request $request, string $auditPrefix): void
    {
        DB::transaction(function () use ($model, $request, $auditPrefix): void {
            $oldValues = $model->toArray();

            $model->delete();

            $this->auditLogService->record("{$auditPrefix}.deleted", $model, $oldValues, [], $request);
        });
    }

    private function normalizeData(array $data): array
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if (isset($data['first_name'], $data['last_name'])) {
            $data['name'] = trim($data['first_name'].' '.$data['last_name']);
        }

        return $data;
    }
}
