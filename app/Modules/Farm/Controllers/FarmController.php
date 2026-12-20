<?php

namespace App\Modules\Farm\Controllers;

use App\Modules\Farm\Models\Farm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FarmController extends Controller
{
    /**
     * Display a listing of farms.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Farm::class);

        if ($request->filled('company_id') && ! $request->user()->hasRole('developer')
            && (int) $request->query('company_id') !== $request->user()->company_id) {
            abort(404);
        }

        $search = $request->string('search')->trim()->toString();

        $farms = Farm::query()
            ->when($request->filled('company_id'), function ($query) use ($request): void {
                $query->where('company_id', $request->integer('company_id'));
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('farm_code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status'));
            })
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->appends(request()->query());

        return response()->json($farms);
    }

    /**
     * Store a newly created farm.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $isDeveloper = $user->hasRole('developer');
        $companyId = $isDeveloper
            ? $request->input('company_id', $user->company_id)
            : $user->company_id;

        $validated = $request->validate([
            'company_id' => $isDeveloper
                ? ['required', 'integer', Rule::exists('companies', 'id')]
                : ['sometimes', 'integer', Rule::in([$user->company_id])],
            'name' => ['required', 'string', 'max:255', Rule::unique('farms', 'name')->where('company_id', $companyId)],
            'farm_code' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('farms', 'farm_code')->where('company_id', $companyId)],
            'address' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(Farm::statuses())],
            'notes' => ['nullable', 'string'],
        ]);

        $companyId = $validated['company_id'] ?? $companyId;
        Gate::authorize('create', [Farm::class, $companyId]);

        $farm = Farm::create([
            ...$validated,
            'company_id' => $companyId,
            'farm_code' => $validated['farm_code'] ?? 'FARM-'.Str::upper((string) Str::ulid()),
        ]);

        return response()->json($farm, 201);
    }

    /**
     * Display the specified farm.
     */
    public function show(Request $request, Farm $farm): JsonResponse
    {
        $this->authorizeCompanyContext($request, $farm);
        Gate::authorize('view', $farm);

        return response()->json($farm);
    }

    /**
     * Update the specified farm.
     */
    public function update(Request $request, Farm $farm): JsonResponse
    {
        $this->authorizeCompanyContext($request, $farm);
        Gate::authorize('update', $farm);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('farms', 'name')->where('company_id', $farm->company_id)->ignore($farm->id)],
            'farm_code' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('farms', 'farm_code')->where('company_id', $farm->company_id)->ignore($farm->id)],
            'address' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(Farm::statuses())],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $farm->update($validated);

        return response()->json($farm);
    }

    /**
     * Remove the specified farm.
     */
    public function destroy(Request $request, Farm $farm): JsonResponse
    {
        $this->authorizeCompanyContext($request, $farm);
        Gate::authorize('delete', $farm);

        $deleted = DB::transaction(function () use ($farm): bool {
            $farm = Farm::query()->lockForUpdate()->findOrFail($farm->id);

            if ($farm->houses()->exists() || $farm->livestocks()->exists()) {
                return false;
            }

            $farm->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'This farm cannot be deleted while it contains houses or livestock.',
            ], 409);
        }

        return response()->json([
            'message' => 'Farm deleted successfully.',
        ]);
    }

    private function authorizeCompanyContext(Request $request, Farm $farm): void
    {
        $companyId = $request->query('company_id');

        if ($companyId !== null && (int) $companyId !== $farm->company_id) {
            abort(404);
        }
    }
}
