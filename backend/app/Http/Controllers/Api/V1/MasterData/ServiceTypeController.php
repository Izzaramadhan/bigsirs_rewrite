<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ServiceType\DeleteServiceType;
use App\Actions\MasterData\ServiceType\SaveServiceType;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\ServiceType\ListServiceTypesRequest;
use App\Http\Requests\MasterData\ServiceType\SaveServiceTypeRequest;
use App\Http\Requests\MasterData\ServiceType\UpdateServiceTypeStatusRequest;
use App\Http\Resources\MasterData\ServiceTypeResource;
use App\Models\MasterData\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class ServiceTypeController
{
    public function index(ListServiceTypesRequest $request): AnonymousResourceCollection
    {
        return ServiceTypeResource::collection($request->paginate(ServiceType::query()));
    }

    public function show(ServiceType $serviceType): ServiceTypeResource
    {
        return ServiceTypeResource::make($serviceType);
    }

    public function store(SaveServiceTypeRequest $request, SaveServiceType $save): JsonResponse
    {
        $serviceType = $save->handle($request->toColumns());

        return ServiceTypeResource::make($serviceType)->response()->setStatusCode(201);
    }

    public function update(SaveServiceTypeRequest $request, ServiceType $serviceType, SaveServiceType $save): ServiceTypeResource
    {
        return ServiceTypeResource::make($save->handle($request->toColumns(), $serviceType));
    }

    public function status(
        UpdateServiceTypeStatusRequest $request,
        ServiceType $serviceType,
        SaveServiceType $save,
    ): ServiceTypeResource {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return ServiceTypeResource::make($save->handle([
            'nama' => (string) $serviceType->nama,
            'status' => $status,
        ], $serviceType));
    }

    public function destroy(ServiceType $serviceType, DeleteServiceType $delete): Response
    {
        $delete->handle($serviceType);

        return response()->noContent();
    }
}
