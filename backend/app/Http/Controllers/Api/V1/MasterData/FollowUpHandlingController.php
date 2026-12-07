<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\FollowUpHandling\DeleteFollowUpHandling;
use App\Actions\MasterData\FollowUpHandling\SaveFollowUpHandling;
use App\Http\Requests\MasterData\FollowUpHandling\ListFollowUpHandlingsRequest;
use App\Http\Requests\MasterData\FollowUpHandling\SaveFollowUpHandlingRequest;
use App\Http\Requests\MasterData\FollowUpHandling\UpdateFollowUpHandlingStatusRequest;
use App\Http\Resources\MasterData\FollowUpHandlingResource;
use App\Models\MasterData\FollowUpHandling;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class FollowUpHandlingController
{
    public function index(ListFollowUpHandlingsRequest $request): AnonymousResourceCollection
    {
        return FollowUpHandlingResource::collection($request->paginate(FollowUpHandling::query()));
    }

    public function show(FollowUpHandling $followUpHandling): FollowUpHandlingResource
    {
        return FollowUpHandlingResource::make($followUpHandling);
    }

    public function store(SaveFollowUpHandlingRequest $request, SaveFollowUpHandling $save): JsonResponse
    {
        $handling = $save->handle($request->toColumns());

        return FollowUpHandlingResource::make($handling)->response()->setStatusCode(201);
    }

    public function update(
        SaveFollowUpHandlingRequest $request,
        FollowUpHandling $followUpHandling,
        SaveFollowUpHandling $save,
    ): FollowUpHandlingResource {
        return FollowUpHandlingResource::make($save->handle($request->toColumns(), $followUpHandling));
    }

    public function status(
        UpdateFollowUpHandlingStatusRequest $request,
        FollowUpHandling $followUpHandling,
        SaveFollowUpHandling $save,
    ): FollowUpHandlingResource {
        return FollowUpHandlingResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $followUpHandling));
    }

    public function destroy(FollowUpHandling $followUpHandling, DeleteFollowUpHandling $delete): Response
    {
        $delete->handle($followUpHandling);

        return response()->noContent();
    }
}
