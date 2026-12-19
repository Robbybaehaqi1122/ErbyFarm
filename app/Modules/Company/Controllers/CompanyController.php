<?php

namespace App\Modules\Company\Controllers;

use App\Modules\Company\Models\Company;
use App\Modules\Company\Requests\ProvisionCompanyRequest;
use App\Modules\User\Enums\Role;
use App\Modules\User\Models\User;
use App\Modules\User\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

class CompanyController extends Controller
{
    /**
     * List companies for the platform developer.
     */
    public function index(): JsonResponse
    {
        return response()->json(
            Company::query()
                ->withCount('users')
                ->orderBy('name')
                ->get()
        );
    }

    /**
     * Create a company and its first administrator atomically.
     */
    public function store(ProvisionCompanyRequest $request): JsonResponse
    {
        $validated = $request->validated();

        [$company, $admin] = DB::transaction(function () use ($validated): array {
            $baseSlug = Str::slug($validated['name']) ?: 'company';
            $slug = $baseSlug;
            $suffix = 2;

            while (Company::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $company = Company::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'is_active' => true,
            ]);

            $admin = User::create([
                'company_id' => $company->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'],
                'organization' => $company->name,
                'phone' => $validated['admin_phone'] ?? null,
                'address' => $validated['admin_address'] ?? null,
                'state' => $validated['admin_state'] ?? null,
                'zip_code' => $validated['admin_zip_code'] ?? null,
                'country' => $validated['admin_country'] ?? null,
                'language' => $validated['admin_language'] ?? null,
                'timezone' => $validated['admin_timezone'] ?? null,
                'currency' => $validated['admin_currency'] ?? null,
                'is_active' => true,
            ]);

            SpatieRole::findOrCreate(Role::Admin->value, 'web');
            $admin->assignRole(Role::Admin->value);

            return [$company, $admin];
        });

        return response()->json([
            'company' => $company->loadCount('users'),
            'admin' => new UserResource($admin->load('roles')),
        ], 201);
    }
}
