<?php

namespace App\Modules\NursingSAE\Events;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NursingSAEOpened
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly NursingSAERecord $record) {}
}
