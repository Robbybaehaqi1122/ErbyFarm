<?php

namespace App\Modules\Finance\Policies;

use App\Modules\Finance\Models\Expense;
use App\Modules\User\Models\User;

class ExpensePolicy
{
    /**
     * Determine whether the user can view any expenses.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'developer', 'operator', 'viewer']);
    }

    /**
     * Determine whether the user can create expenses.
     */
    public function create(User $user): bool
    {
        return $user->company_id !== null && $user->hasRole(['admin', 'developer', 'operator']);
    }

    /**
     * Determine whether the user can view the expense.
     */
    public function view(User $user, Expense $expense): bool
    {
        return $user->canAccessCompany($expense->company_id)
            && $user->hasRole(['admin', 'developer', 'operator', 'viewer']);
    }

    /**
     * Determine whether the user can update the expense.
     */
    public function update(User $user, Expense $expense): bool
    {
        return $user->canAccessCompany($expense->company_id)
            && $user->hasRole(['admin', 'developer', 'operator']);
    }

    /**
     * Determine whether the user can delete the expense.
     */
    public function delete(User $user, Expense $expense): bool
    {
        return $user->canAccessCompany($expense->company_id)
            && $user->hasRole(['admin', 'developer']);
    }
}
