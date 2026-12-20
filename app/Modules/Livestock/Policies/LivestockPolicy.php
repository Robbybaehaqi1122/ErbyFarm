<?php

namespace App\Modules\Livestock\Policies;

use App\Modules\Livestock\Models\Livestock;
use App\Modules\User\Models\User;

class LivestockPolicy
{
    /**
     * Determine whether the user can view any livestock records.
     */
    public function viewAny(User $user): bool
    {
        return $user->canAccessModule('livestock', 'view');
    }

    /**
     * Determine whether the user can create livestock records.
     */
    public function create(User $user, ?int $companyId = null): bool
    {
        $hasCompanyContext = $user->hasRole('developer')
            ? $companyId !== null
            : $user->company_id !== null;

        return $hasCompanyContext && $user->canAccessModule('livestock', 'create');
    }

    /**
     * Determine whether the user can view the livestock record.
     */
    public function view(User $user, Livestock $livestock): bool
    {
        return $user->canAccessCompany($livestock->company_id)
            && $user->canAccessModule('livestock', 'view');
    }

    /**
     * Determine whether the user can update the livestock record.
     */
    public function update(User $user, Livestock $livestock): bool
    {
        return $user->canAccessCompany($livestock->company_id)
            && $user->canAccessModule('livestock', 'update');
    }

    /**
     * Determine whether the user can delete the livestock record.
     */
    public function delete(User $user, Livestock $livestock): bool
    {
        return $user->canAccessCompany($livestock->company_id)
            && $user->canAccessModule('livestock', 'delete');
    }
}
