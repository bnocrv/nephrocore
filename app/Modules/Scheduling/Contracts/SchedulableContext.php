<?php

namespace App\Modules\Scheduling\Contracts;

interface SchedulableContext
{
    public function schedulingContextType(): string;

    public function schedulingPayload(): array;
}
