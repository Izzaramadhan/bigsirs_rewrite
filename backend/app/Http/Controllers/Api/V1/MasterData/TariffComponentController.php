<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\TariffComponent\DeleteTariffComponent;
use App\Actions\MasterData\TariffComponent\SaveTariffComponent;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\TariffComponent\ListTariffComponentsRequest;
use App\Http\Requests\MasterData\TariffComponent\SaveTariffComponentRequest;
use App\Http\Requests\MasterData\TariffComponent\UpdateTariffComponentStatusRequest;
use App\Http\Resources\MasterData\TariffComponentResource;
use App\Models\MasterData\TariffComponent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class TariffComponentController
{
    public function index(ListTariffComponentsRequest $request): AnonymousResourceCollection
    {
        return TariffComponentResource::collection($request->paginate(TariffComponent::query()));
    }

    public function show(TariffComponent $tariffComponent): TariffComponentResource
    {
        return TariffComponentResource::make($tariffComponent);
    }

    public function store(SaveTariffComponentRequest $request, SaveTariffComponent $save): JsonResponse
    {
        $component = $save->handle($request->toColumns());

        return TariffComponentResource::make($component)->response()->setStatusCode(201);
    }

    public function update(
        SaveTariffComponentRequest $request,
        TariffComponent $tariffComponent,
        SaveTariffComponent $save,
    ): TariffComponentResource {
        return TariffComponentResource::make($save->handle($request->toColumns(), $tariffComponent));
    }

    public function status(
        UpdateTariffComponentStatusRequest $request,
        TariffComponent $tariffComponent,
        SaveTariffComponent $save,
    ): TariffComponentResource {
        return TariffComponentResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $tariffComponent));
    }

    public function destroy(TariffComponent $tariffComponent, DeleteTariffComponent $delete): Response
    {
        $delete->handle($tariffComponent);

        return response()->noContent();
    }
}
