<?php

namespace App\Modules\Operations\Services;

use App\Models\User;

class OperationalRealtimePanelService
{
    public function __construct(private readonly OperationalPanelDataService $data) {}

    public function panel(User $user): array
    {
        return $this->data->data($user);
    }

    public function liveData(User $user): array
    {
        return $this->data->data($user);
    }
}
