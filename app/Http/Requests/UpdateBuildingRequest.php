<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        $buildingId = $this->route('id');

        return [
            'name'             => 'nullable|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:buildings,slug,' . $buildingId,
            'building_code'    => 'nullable|string|max:50',
            'category'         => 'nullable|string|in:library,academic_block,laboratory,administration,other',
            'aliases'          => 'nullable|array',
            'aliases.*'        => 'string|max:100',
            'latitude'         => 'nullable|numeric|between:-90,90',
            'longitude'        => 'nullable|numeric|between:-180,180',
            'boundary_geojson' => 'nullable|string',
        ];
    }
}
