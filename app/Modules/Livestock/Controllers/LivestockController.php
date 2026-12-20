<?php

namespace App\Modules\Livestock\Controllers;

use App\Modules\Livestock\Models\Livestock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LivestockController extends Controller
{
    /**
     * Display a listing of livestock (flock) records.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Livestock::class);

        $search = $request->string('search')->trim()->toString();

        $livestocks = Livestock::query()
            ->with(['farm:id,name,farm_code,capacity,status', 'house:id,farm_id,name,code,capacity'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('farm', function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%");
                    })->orWhereHas('house', function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
                });
            })
            ->when($request->filled('farm_id'), function ($query) use ($request): void {
                $query->where('farm_id', $request->integer('farm_id'));
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->string('status'));
            })
            ->latest('entry_date')
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->appends(request()->query());

        return response()->json($livestocks);
    }

    /**
     * Store a newly created livestock record.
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
            'farm_id' => ['required', 'integer', Rule::exists('farms', 'id')->where('company_id', $companyId)],
            'house_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('houses', 'id')
                    ->where('company_id', $companyId)
                    ->where('farm_id', $request->input('farm_id')),
            ],
            'initial_population' => ['required', 'integer', 'min:1'],
            'current_population' => ['nullable', 'integer', 'min:0'],
            'entry_date' => ['required', 'date'],
            'age_weeks' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(Livestock::statuses())],
        ]);

        $companyId = $validated['company_id'] ?? $companyId;
        Gate::authorize('create', [Livestock::class, $companyId]);

        $validated['current_population'] ??= $validated['initial_population'];
        $validated['age_weeks'] ??= $this->ageInWeeks($validated['entry_date']);

        $livestock = Livestock::create([
            ...$validated,
            'company_id' => $companyId,
        ]);

        return response()->json($livestock->load([
            'farm:id,name,farm_code,capacity,status',
            'house:id,farm_id,name,code,capacity',
        ]), 201);
    }

    /**
     * Display the specified livestock record.
     */
    public function show(Livestock $livestock): JsonResponse
    {
        Gate::authorize('view', $livestock);

        return response()->json($livestock->load([
            'farm:id,name,farm_code,capacity,status',
            'house:id,farm_id,name,code,capacity',
        ]));
    }

    /**
     * Update the specified livestock record.
     */
    public function update(Request $request, Livestock $livestock): JsonResponse
    {
        Gate::authorize('update', $livestock);

        $farmId = $request->input('farm_id', $livestock->farm_id);
        $validated = $request->validate([
            'farm_id' => ['sometimes', 'integer', Rule::exists('farms', 'id')->where('company_id', $livestock->company_id)],
            'house_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('houses', 'id')
                    ->where('company_id', $livestock->company_id)
                    ->where('farm_id', $farmId),
            ],
            'initial_population' => ['sometimes', 'integer', 'min:1'],
            'current_population' => ['sometimes', 'integer', 'min:0'],
            'entry_date' => ['sometimes', 'date'],
            'age_weeks' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(Livestock::statuses())],
        ]);

        if (array_key_exists('farm_id', $validated) && ! array_key_exists('house_id', $validated)) {
            $validated['house_id'] = null;
        }

        if (array_key_exists('entry_date', $validated) && ! array_key_exists('age_weeks', $validated)) {
            $validated['age_weeks'] = $this->ageInWeeks($validated['entry_date']);
        }

        $livestock->update($validated);

        return response()->json($livestock->load([
            'farm:id,name,farm_code,capacity,status',
            'house:id,farm_id,name,code,capacity',
        ]));
    }

    /**
     * Remove the specified livestock record.
     */
    public function destroy(Livestock $livestock): JsonResponse
    {
        Gate::authorize('delete', $livestock);

        $livestock->delete();

        return response()->json([
            'message' => 'Livestock deleted successfully.',
        ]);
    }

    /**
     * Calculate the age in weeks from the entry date.
     */
    private function ageInWeeks(string $entryDate): int
    {
        return max(0, (int) Carbon::parse($entryDate)->startOfDay()->diffInWeeks(now()->startOfDay()));
    }
}
