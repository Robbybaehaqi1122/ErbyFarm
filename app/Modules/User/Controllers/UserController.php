<?php

namespace App\Modules\User\Controllers;

use App\Modules\User\Models\User;
use App\Modules\User\Requests\StoreUserRequest;
use App\Modules\User\Requests\UpdateUserPasswordRequest;
use App\Modules\User\Requests\UpdateUserRequest;
use App\Modules\User\Requests\UpdateUserRoleRequest;
use App\Modules\User\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Spatie\Permission\Models\Role as SpatieRole;

class UserController extends Controller
{
    /**
     * Paginate users with their assigned roles.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->string('search')->trim()->toString();
        $actor = $request->user();

        $users = User::query()
            ->with(['roles', 'company'])
            ->when(! $actor->hasRole('developer'), fn ($query) => $query->where('company_id', $actor->company_id))
            ->when($actor->hasRole('developer') && $request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return UserResource::collection($users);
    }

    /**
     * Show a single user.
     */
    public function show(User $user): JsonResponse
    {
        abort_unless(request()->user()->can('view', $user), 404);

        return response()->json([
            'user' => new UserResource($user->load('roles')),
        ]);
    }

    /**
     * Create a new user.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $companyId = $request->user()->hasRole('developer')
            ? $request->validated('company_id')
            : $request->user()->company_id;

        $user = User::create([
            'company_id' => $companyId,
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
        ]);

        // Ensure the role exists in the database before assigning (Spatie).
        SpatieRole::findOrCreate($request->validated('role'), 'web');

        $user->assignRole($request->validated('role'));

        return response()->json([
            'user' => new UserResource($user->load('roles')),
        ], 201);
    }

    /**
     * Update user profile and account details.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        $accountFields = [
            'name',
            'email',
            'organization',
            'phone',
            'address',
            'state',
            'zip_code',
            'country',
            'language',
            'timezone',
            'currency',
            'avatar_url',
            'is_active',
        ];

        $updateData = [];
        foreach ($accountFields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        $user->update($updateData);

        if (array_key_exists('role', $data)) {
            // Ensure the role exists in the database before syncing (Spatie).
            SpatieRole::findOrCreate($data['role'], 'web');
            $user->syncRoles([$data['role']]);
        }

        return response()->json([
            'user' => new UserResource($user->fresh('roles')),
        ]);
    }

    /**
     * Replace the user's role.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        // Ensure the role exists in the database before syncing (Spatie).
        SpatieRole::findOrCreate($request->validated('role'), 'web');

        $user->syncRoles([$request->validated('role')]);

        return response()->json([
            'user' => new UserResource($user->fresh('roles')),
        ]);
    }

    /**
     * Change a user's password.
     */
    public function updatePassword(UpdateUserPasswordRequest $request, User $user): JsonResponse
    {
        $user->update([
            'password' => $request->validated('password'),
        ]);

        return response()->json([
            'message' => 'Password pengguna berhasil diubah.',
        ]);
    }

    /**
     * Delete a user. Admins cannot delete themselves through this endpoint.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($request->user()->is($user), 422, 'You cannot delete your own account.');
        abort_unless($request->user()->can('delete', $user), 404);

        $user->delete();

        return response()->json([
            'message' => 'User deleted.',
        ]);
    }
}
