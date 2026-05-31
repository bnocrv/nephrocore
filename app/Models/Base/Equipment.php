<?php

namespace App\Models\Base;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use SoftDeletes;

    protected $table = 'equipment';

    protected $fillable = [
        'unit_id',
        'room_id',
        'name',
        'serial_number',
        'manufacturer',
        'model',
        'type',
        'status',
        'last_maintenance_at',
        'next_maintenance_at',
    ];

    protected function casts(): array
    {
        return ['last_maintenance_at' => 'date', 'next_maintenance_at' => 'date'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
