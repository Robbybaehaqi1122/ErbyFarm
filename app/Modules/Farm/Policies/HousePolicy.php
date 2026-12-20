<?php

namespace App\Modules\Farm\Policies;

use App\Modules\Farm\Models\Farm;
use App\Modules\Farm\Models\House;
use App\Modules\User\Models\User;

class HousePolicy
{
    public function viewAny(User $user, Farm $farm): bool
    {
        return $user->canAccessCompany($farm->company_id)
            && $user->canAccessModule('houses', 'view');
    }

    public function create(User $user, Farm $farm): bool
    {
        return $user->canAccessCompany($farm->company_id)
            && $user->canAccessModule('houses', 'create');
    }

    public function view(User $user, House $house): bool
    {
        return $user->canAccessCompany($house->company_id)
            && $user->canAccessModule('houses', 'view');
    }

    public function update(User $user, House $house): bool
    {
        return $user->canAccessCompany($house->company_id)
            && $user->canAccessModule('houses', 'update');
    }

    public function delete(User $user, House $house): bool
    {
        return $user->canAccessCompany($house->company_id)
            && $user->canAccessModule('houses', 'delete');
    }
}
