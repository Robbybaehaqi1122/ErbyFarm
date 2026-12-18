<?php

namespace App\Modules\Company\Models;

use App\Modules\Company\Database\Factories\CompanyFactory;
use App\Modules\Farm\Models\Farm;
use App\Modules\Finance\Models\Expense;
use App\Modules\Health\Models\HealthRecord;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Livestock\Models\Livestock;
use App\Modules\Production\Models\DailyProduction;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * The factory lives inside the module, so point Eloquent at it explicitly.
     */
    protected static function newFactory(): CompanyFactory
    {
        return CompanyFactory::new();
    }

    /**
     * The users belonging to this company.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The farms belonging to this company.
     */
    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class);
    }

    /**
     * The livestock records belonging to this company.
     */
    public function livestocks(): HasMany
    {
        return $this->hasMany(Livestock::class);
    }

    /**
     * The daily production records belonging to this company.
     */
    public function dailyProductions(): HasMany
    {
        return $this->hasMany(DailyProduction::class);
    }

    /**
     * The expenses belonging to this company.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * The inventory items belonging to this company.
     */
    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    /**
     * The health records belonging to this company.
     */
    public function healthRecords(): HasMany
    {
        return $this->hasMany(HealthRecord::class);
    }
}
