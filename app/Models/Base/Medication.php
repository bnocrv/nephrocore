<?php

namespace App\Models\Base;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medication extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'active_ingredient', 'presentation', 'unit_of_measure', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
