<?php

namespace App\Modules\Farm\Requests;

use App\Modules\Farm\Models\House;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $farm = $this->route('farm');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', Rule::unique('houses', 'code')->where('farm_id', $farm->id)],
            'status' => ['sometimes', Rule::in(House::statuses())],
            'description' => ['nullable', 'string'],
            'environment_type' => ['required', Rule::in(House::environmentTypes())],
            'housing_system' => ['nullable', Rule::in(House::housingSystems())],
            'floor_type' => ['nullable', Rule::in(House::floorTypes())],
            'house_function' => ['nullable', Rule::in(House::functions())],
            'chicken_type' => ['nullable', Rule::in(House::chickenTypes())],
            'length_m' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'width_m' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'side_height_m' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'roof_type' => ['required', Rule::in(House::roofTypes())],
            'roof_ridge_height_m' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'capacity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'ventilation_type' => ['nullable', 'string', 'max:100'],
            'feeding_system' => ['nullable', 'string', 'max:100'],
            'drinking_system' => ['nullable', 'string', 'max:100'],
        ];
    }
}
