<?php

namespace App\Modules\Farm\Controllers;

use App\Modules\Farm\Models\Farm;
use App\Modules\Farm\Models\House;
use App\Modules\Farm\Requests\StoreHouseRequest;
use App\Modules\Farm\Requests\UpdateHouseRequest;
use App\Modules\Farm\Resources\HouseResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class HouseController extends Controller
{
    public function index(Request $request, Farm $farm): AnonymousResourceCollection
    {
        $this->authorizeFarmContext($request, $farm);
        Gate::authorize('viewAny', [House::class, $farm]);

        $houses = House::query()
            ->where('farm_id', $farm->id)
            ->withCount('livestocks')
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->appends($request->query());

        return HouseResource::collection($houses);
    }

    public function store(StoreHouseRequest $request, Farm $farm): JsonResponse
    {
        $this->authorizeFarmContext($request, $farm);
        Gate::authorize('create', [House::class, $farm]);

        $house = House::create([
            ...$request->validated(),
            'company_id' => $farm->company_id,
            'farm_id' => $farm->id,
        ]);

        return (new HouseResource($house))->response()->setStatusCode(201);
    }

    public function show(Request $request, Farm $farm, House $house): HouseResource
    {
        $this->authorizeHouseContext($request, $farm, $house);
        Gate::authorize('view', $house);

        return new HouseResource(
            $house->load('farm:id,name,farm_code')->loadCount('livestocks')
        );
    }

    public function update(UpdateHouseRequest $request, Farm $farm, House $house): HouseResource
    {
        $this->authorizeHouseContext($request, $farm, $house);
        Gate::authorize('update', $house);

        $house->update($request->validated());

        return new HouseResource($house->loadCount('livestocks'));
    }

    public function destroy(Request $request, Farm $farm, House $house): JsonResponse
    {
        $this->authorizeHouseContext($request, $farm, $house);
        Gate::authorize('delete', $house);

        $deleted = DB::transaction(function () use ($house): bool {
            $house = House::query()->lockForUpdate()->findOrFail($house->id);

            if ($house->livestocks()->exists()) {
                return false;
            }

            $house->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'This house cannot be deleted while livestock is assigned to it.',
            ], 409);
        }

        return response()->json([
            'message' => 'House deleted successfully.',
        ]);
    }

    private function authorizeFarmContext(Request $request, Farm $farm): void
    {
        $companyId = $request->query('company_id');

        if ($companyId !== null && (int) $companyId !== $farm->company_id) {
            abort(404);
        }
    }

    private function authorizeHouseContext(Request $request, Farm $farm, House $house): void
    {
        $this->authorizeFarmContext($request, $farm);

        if ($house->farm_id !== $farm->id) {
            abort(404);
        }
    }
}
