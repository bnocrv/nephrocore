<?php

namespace App\Models\Dialysis;

use App\Models\Base\Employee;
use App\Models\Inventory\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisMedication extends Model
{
    protected $fillable = ['dialysis_session_id', 'product_id', 'administered_by', 'medication_name', 'dosage', 'administered_at'];

    protected function casts(): array
    {
        return ['administered_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function administeredBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'administered_by');
    }
}
