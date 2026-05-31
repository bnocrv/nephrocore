<?php

namespace App\Models\Base;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supply extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'category', 'unit_of_measure', 'minimum_stock', 'is_active'];

    protected function casts(): array
    {
        return ['minimum_stock' => 'decimal:3', 'is_active' => 'boolean'];
    }
}
