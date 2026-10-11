<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'room_name'  => 'nullable|string|max:255',
            'room_code'  => 'nullable|string|max:50',
            'room_type'  => 'nullable|string|in:lecture_hall,lab,office,library,other',
            'floor'      => 'nullable|string|max:50',
            'latitude'   => 'nullable|numeric|between:-90,90',
            'longitude'  => 'nullable|numeric|between:-180,180',
            'is_active'  => 'nullable|boolean',
        ];
    }
}
