<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveDialysisMachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('move', $this->route('machine')) ?? false;
    }

    public function rules(): array
    {
        return ['room_id' => ['nullable', Rule::exists('dialysis_rooms', 'id')->where('unit_id', session('current_unit_id'))], 'station_id' => ['nullable', Rule::exists('dialysis_stations', 'id')->where('unit_id', session('current_unit_id'))], 'sector_id' => ['nullable', Rule::exists('dialysis_sectors', 'id')->where('unit_id', session('current_unit_id'))]];
    }
}
