<?php

namespace App\Modules\User\Controllers;

use App\Modules\User\Models\User;
use App\Modules\User\Requests\UpdateUserPermissionsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class UserPermissionController extends Controller
{
    /**
     * Return a company's member's direct module permissions.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->ensureCanManageMember($request, $user);

        return response()->json($this->permissionData($user));
    }

    /**
     * Replace the user's explicit module permissions.
     */
    public function update(UpdateUserPermissionsRequest $request, User $user): JsonResponse
    {
        $this->ensureCanManageMember($request, $user);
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
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->ensureCanManageMember($request, $user);

        DB::transaction(function () use ($user): void {
            $user->syncPermissions([]);
            $user->forceFill(['permissions_configured' => false])->save();
        });

        return response()->json($this->permissionData($user->fresh()));
    }

    private function ensureCanManageMember(Request $request, User $target): void
    {
        $actor = $request->user();

        abort_unless(
            $actor instanceof User && $actor->canManageModulePermissionsFor($target),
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
