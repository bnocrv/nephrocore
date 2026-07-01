<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDialysisRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('room')) ?? false;
    }

    public function rules(): array
    {
        $room = $this->route('room');

        return ['sector_id' => ['nullable', Rule::exists('dialysis_sectors', 'id')->where('unit_id', session('current_unit_id'))], 'name' => ['required', 'string', 'max:255'], 'code' => ['required', 'string', 'max:50', Rule::unique('dialysis_rooms')->where('unit_id', session('current_unit_id'))->ignore($room?->id)->withoutTrashed()], 'description' => ['nullable', 'string'], 'room_type' => ['required', Rule::enum(DialysisRoomType::class)], 'floor' => ['nullable', 'string', 'max:50'], 'capacity' => ['nullable', 'integer', 'min:0'], 'status' => ['required', Rule::enum(DialysisRoomStatus::class)], 'active' => ['nullable', 'boolean'], 'sort_order' => ['nullable', 'integer', 'min:0']];
    }
}
