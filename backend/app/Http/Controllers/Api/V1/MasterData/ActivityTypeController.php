<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ActivityType\DeleteActivityType;
use App\Actions\MasterData\ActivityType\SaveActivityType;
use App\Http\Requests\MasterData\ActivityType\ListActivityTypesRequest;
use App\Http\Requests\MasterData\ActivityType\SaveActivityTypeRequest;
use App\Http\Requests\MasterData\ActivityType\UpdateActivityTypeStatusRequest;
use App\Http\Resources\MasterData\ActivityTypeResource;
use App\Models\MasterData\ActivityType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class ActivityTypeController
{
    public function index(ListActivityTypesRequest $request): AnonymousResourceCollection
    {
        $query = $request->applyWithParentSearch(
            ActivityType::query()->with('parent:id,nama'),
        );

        return ActivityTypeResource::collection(
            $query->paginate($request->perPage())->withQueryString(),
        );
    }

    public function show(ActivityType $activityType): ActivityTypeResource
    {
        return ActivityTypeResource::make($activityType->load('parent:id,nama'));
    }

    public function store(SaveActivityTypeRequest $request, SaveActivityType $save): JsonResponse
    {
        $activityType = $save->handle($request->toColumns());

        return ActivityTypeResource::make($activityType)->response()->setStatusCode(201);
    }

    public function update(SaveActivityTypeRequest $request, ActivityType $activityType, SaveActivityType $save): ActivityTypeResource
    {
        return ActivityTypeResource::make($save->handle($request->toColumns(), $activityType));
    }

    public function status(
        UpdateActivityTypeStatusRequest $request,
        ActivityType $activityType,
        SaveActivityType $save,
    ): ActivityTypeResource {
        return ActivityTypeResource::make($save->handle([
            'nama' => $activityType->nama,
            'status' => $request->boolean('is_active'),
        ], $activityType));
    }

    public function destroy(ActivityType $activityType, DeleteActivityType $delete): Response
    {
        $delete->handle($activityType);

        return response()->noContent();
    }
}
