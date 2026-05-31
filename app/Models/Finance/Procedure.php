<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Procedure extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'default_price', 'is_active'];

    protected function casts(): array
    {
        return ['default_price' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
