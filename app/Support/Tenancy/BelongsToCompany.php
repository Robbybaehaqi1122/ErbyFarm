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
            $user = Auth::user();

            if ($user?->hasRole('developer') && $model->company_id !== null) {
                return;
            }

            if ($user?->company_id) {
                $model->company_id = $user->company_id;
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
