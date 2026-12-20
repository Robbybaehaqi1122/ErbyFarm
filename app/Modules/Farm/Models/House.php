<?php

namespace App\Modules\Farm\Models;

use App\Modules\Livestock\Models\Livestock;
use App\Support\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class House extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'farm_id',
        'name',
        'code',
        'status',
        'description',
        'environment_type',
        'housing_system',
        'floor_type',
        'house_function',
        'chicken_type',
        'length_m',
        'width_m',
        'side_height_m',
        'roof_type',
        'roof_ridge_height_m',
        'capacity',
        'ventilation_type',
        'feeding_system',
        'drinking_system',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'farm_id' => 'integer',
            'length_m' => 'decimal:2',
            'width_m' => 'decimal:2',
            'side_height_m' => 'decimal:2',
            'roof_ridge_height_m' => 'decimal:2',
            'capacity' => 'integer',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function livestocks(): HasMany
    {
        return $this->hasMany(Livestock::class);
    }

    public static function statuses(): array
    {
        return ['active', 'maintenance', 'inactive'];
    }

    public static function environmentTypes(): array
    {
        return ['open_house', 'closed_house', 'semi_closed_house'];
    }

    public static function housingSystems(): array
    {
        return ['floor', 'cage', 'free_range'];
    }

    public static function floorTypes(): array
    {
        return ['deep_litter', 'slatted_floor', 'solid_floor'];
    }

    public static function functions(): array
    {
        return ['brooding', 'grower', 'finisher', 'layer', 'breeder'];
    }

    public static function chickenTypes(): array
    {
        return ['broiler', 'layer', 'kampung', 'breeder'];
    }

    public static function roofTypes(): array
    {
        return ['gable', 'mono_pitch', 'flat'];
    }
}
