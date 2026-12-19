<?php

namespace App\Modules\Health\Policies;

use App\Modules\Health\Models\HealthRecord;
use App\Modules\User\Models\User;

class HealthRecordPolicy
{
    /**
     * Determine whether the user can view any health records.
     */
    public function viewAny(User $user): bool
    {
        return $user->canAccessModule('health', 'view');
    }

    /**
     * Determine whether the user can create health records.
     */
    public function create(User $user): bool
    {
        return $user->company_id !== null && $user->canAccessModule('health', 'create');
    }

    /**
     * Determine whether the user can view the health record.
     */
    public function view(User $user, HealthRecord $healthRecord): bool
    {
        return $user->canAccessCompany($healthRecord->company_id)
            && $user->canAccessModule('health', 'view');
    }

    /**
     * Determine whether the user can update the health record.
     */
    public function update(User $user, HealthRecord $healthRecord): bool
    {
        return $user->canAccessCompany($healthRecord->company_id)
            && $user->canAccessModule('health', 'update');
    }

    /**
     * Determine whether the user can delete the health record.
     */
    public function delete(User $user, HealthRecord $healthRecord): bool
    {
        return $user->canAccessCompany($healthRecord->company_id)
            && $user->canAccessModule('health', 'delete');
    }
}
