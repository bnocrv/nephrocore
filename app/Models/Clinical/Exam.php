<?php

namespace App\Models\Clinical;

use App\Models\Base\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use SoftDeletes;

    protected $fillable = ['patient_id', 'requested_by', 'name', 'requested_at', 'collected_at', 'resulted_at', 'status', 'result_data'];

    protected function casts(): array
    {
        return [
            'requested_at' => 'date',
            'collected_at' => 'date',
            'resulted_at' => 'date',
            'result_data' => 'array',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
