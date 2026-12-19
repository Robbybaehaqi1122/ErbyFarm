<?php

namespace App\Modules\User\Controllers;

use App\Modules\User\Enums\Role;
use App\Modules\User\Models\User;
use App\Modules\User\Requests\UpdateUserPermissionsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class UserPermissionController extends Controller
{
    /**
     * Return a company's member's direct module permissions.
     */
    public function show(User $user): JsonResponse
    {
        $this->ensureCompanyUser($user);

        return response()->json($this->permissionData($user));
    }

    /**
     * Replace the user's explicit module permissions.
     */
    public function update(UpdateUserPermissionsRequest $request, User $user): JsonResponse
    {
        $this->ensureCompanyUser($user);
        $permissionNames = $request->validated('permissions');

        DB::transaction(function () use ($user, $permissionNames): void {
            $permissions = collect($permissionNames)
                ->map(fn (string $name): Permission => Permission::findOrCreate($name, 'web'));

            $user->syncPermissions($permissions);
            $user->forceFill(['permissions_configured' => true])->save();
        });

        return response()->json($this->permissionData($user->fresh()));
    }

    /**
     * Remove explicit permissions and return the user to role-based defaults.
     */
    public function destroy(User $user): JsonResponse
    {
        $this->ensureCompanyUser($user);

        DB::transaction(function () use ($user): void {
            $user->syncPermissions([]);
            $user->forceFill(['permissions_configured' => false])->save();
        });

        return response()->json($this->permissionData($user->fresh()));
    }

    /**
     * Prevent platform accounts and unassigned users from being configured here.
     */
    private function ensureCompanyUser(User $user): void
    {
        abort_unless(
            $user->company_id !== null && ! $user->hasRole(Role::Developer->value),
            404
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function permissionData(User $user): array
    {
        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'company_id' => $user->company_id,
                'roles' => $user->getRoleNames(),
                'permissions_configured' => (bool) $user->permissions_configured,
                'module_permissions' => $user->getDirectPermissions()->pluck('name')->values(),
            ],
        ];
    }
}
