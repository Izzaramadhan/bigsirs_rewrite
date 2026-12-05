<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Occupation\DeleteOccupation;
use App\Actions\MasterData\Occupation\SaveOccupation;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Occupation\ListOccupationsRequest;
use App\Http\Requests\MasterData\Occupation\SaveOccupationRequest;
use App\Http\Requests\MasterData\Occupation\UpdateOccupationStatusRequest;
use App\Http\Resources\MasterData\OccupationResource;
use App\Models\MasterData\Occupation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class OccupationController
{
    public function index(ListOccupationsRequest $request): AnonymousResourceCollection
    {
        return OccupationResource::collection($request->paginate(Occupation::query()));
    }

    public function show(Occupation $occupation): OccupationResource
    {
        return OccupationResource::make($occupation);
    }

    public function store(SaveOccupationRequest $request, SaveOccupation $save): JsonResponse
    {
        $occupation = $save->handle($request->toColumns());

        return OccupationResource::make($occupation)->response()->setStatusCode(201);
    }

    public function update(SaveOccupationRequest $request, Occupation $occupation, SaveOccupation $save): OccupationResource
    {
        return OccupationResource::make($save->handle($request->toColumns(), $occupation));
    }

    public function status(UpdateOccupationStatusRequest $request, Occupation $occupation, SaveOccupation $save): OccupationResource
    {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return OccupationResource::make($save->handle(['pekerjaan' => $occupation->pekerjaan, 'status' => $status], $occupation));
    }

    public function destroy(Occupation $occupation, DeleteOccupation $delete): Response
    {
        $delete->handle($occupation);

        return response()->noContent();
    }
}
