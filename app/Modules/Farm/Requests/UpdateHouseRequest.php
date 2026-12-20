<?php

namespace App\Modules\Farm\Requests;

use App\Modules\Farm\Models\House;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $farm = $this->route('farm');
        $house = $this->route('house');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('houses', 'code')
                ->where('farm_id', $farm->id)
                ->ignore($house->id)],
            'status' => ['sometimes', 'required', Rule::in(House::statuses())],
            'description' => ['sometimes', 'nullable', 'string'],
            'environment_type' => ['sometimes', 'required', Rule::in(House::environmentTypes())],
            'housing_system' => ['sometimes', 'nullable', Rule::in(House::housingSystems())],
            'floor_type' => ['sometimes', 'nullable', Rule::in(House::floorTypes())],
            'house_function' => ['sometimes', 'nullable', Rule::in(House::functions())],
            'chicken_type' => ['sometimes', 'nullable', Rule::in(House::chickenTypes())],
            'length_m' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'width_m' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'side_height_m' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'roof_type' => ['sometimes', 'required', Rule::in(House::roofTypes())],
            'roof_ridge_height_m' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:4294967295'],
            'ventilation_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'feeding_system' => ['sometimes', 'nullable', 'string', 'max:100'],
            'drinking_system' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
