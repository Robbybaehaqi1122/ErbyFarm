<?php

namespace App\Support\Tenancy;

use App\Modules\Company\Models\Company;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToCompany
{
    /**
     * Add company filtering and assign ownership when a record is created.
     */
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model): void {
            $companyId = Auth::user()?->company_id;

            if ($companyId) {
                $model->company_id = $companyId;
            }
        });
    }

    /**
     * The company that owns this record.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
