<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Modules\InsuranceBilling\Models\TissVersion;

class TissVersionService
{
    public function active(): ?TissVersion
    {
        return TissVersion::query()->where('active', true)->latest('id')->first();
    }

    public function create(array $data): TissVersion
    {
        return TissVersion::query()->create($data);
    }
}
