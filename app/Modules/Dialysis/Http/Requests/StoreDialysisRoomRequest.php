<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Models\DialysisRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDialysisRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DialysisRoom::class) ?? false;
    }

    public function rules(): array
    {
        return ['sector_id' => ['nullable', Rule::exists('dialysis_sectors', 'id')->where('unit_id', session('current_unit_id'))], 'name' => ['required', 'string', 'max:255'], 'code' => ['required', 'string', 'max:50', Rule::unique('dialysis_rooms')->where('unit_id', session('current_unit_id'))->withoutTrashed()], 'description' => ['nullable', 'string'], 'room_type' => ['required', Rule::enum(DialysisRoomType::class)], 'floor' => ['nullable', 'string', 'max:50'], 'capacity' => ['nullable', 'integer', 'min:0'], 'status' => ['required', Rule::enum(DialysisRoomStatus::class)], 'active' => ['nullable', 'boolean'], 'sort_order' => ['nullable', 'integer', 'min:0']];
    }
}
