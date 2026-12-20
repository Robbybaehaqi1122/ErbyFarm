<?php

namespace App\Modules\Farm\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HouseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'farm_id' => $this->farm_id,
            'farm' => $this->whenLoaded('farm', fn (): array => [
                'id' => $this->farm->id,
                'name' => $this->farm->name,
                'farm_code' => $this->farm->farm_code,
            ]),
            'name' => $this->name,
            'code' => $this->code,
            'status' => $this->status,
            'description' => $this->description,
            'environment_type' => $this->environment_type,
            'housing_system' => $this->housing_system,
            'floor_type' => $this->floor_type,
            'house_function' => $this->house_function,
            'chicken_type' => $this->chicken_type,
            'length_m' => $this->length_m,
            'width_m' => $this->width_m,
            'side_height_m' => $this->side_height_m,
            'roof_type' => $this->roof_type,
            'roof_ridge_height_m' => $this->roof_ridge_height_m,
            'capacity' => $this->capacity,
            'ventilation_type' => $this->ventilation_type,
            'feeding_system' => $this->feeding_system,
            'drinking_system' => $this->drinking_system,
            'livestocks_count' => $this->whenCounted('livestocks'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
