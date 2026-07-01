<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Models\DialysisPrescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DialysisPrescriptionVersionService
{
    public function __construct(private readonly DialysisPrescriptionService $prescriptions) {}

    public function newVersion(DialysisPrescription $source, array $overrides, User $actor, ?Request $request = null): DialysisPrescription
    {
        return DB::transaction(function () use ($source, $overrides, $actor, $request): DialysisPrescription {
            $source->forceFill(['status' => DialysisPrescriptionStatus::Replaced->value, 'is_current' => false, 'updated_by' => $actor->id])->save();
            $data = array_merge($source->replicate(['uuid', 'prescription_number', 'status', 'is_current', 'finalized_at', 'finalized_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'created_by', 'updated_by'])->toArray(), $overrides);
            $data['version'] = ((int) $source->version) + 1;
            $new = $this->prescriptions->create($source->patient, $data, $actor, $request);
            $this->prescriptions->audit('dialysis_prescription.version_created', $new, ['replaces_id' => $source->id], $request);
            $this->prescriptions->timelineEvent($new, 'Nova versão de prescrição dialítica criada', 'info', $actor, $request);

            return $new;
        });
    }
}
