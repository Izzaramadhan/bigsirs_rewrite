<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\TariffType\DeleteTariffType;
use App\Actions\MasterData\TariffType\SaveTariffType;
use App\Http\Requests\MasterData\TariffType\ListTariffTypesRequest;
use App\Http\Requests\MasterData\TariffType\SaveTariffTypeRequest;
use App\Http\Requests\MasterData\TariffType\UpdateTariffTypeStatusRequest;
use App\Http\Resources\MasterData\TariffTypeResource;
use App\Models\MasterData\TariffType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class TariffTypeController
{
    private const RELATION = 'components.component:id,kode,nama,status';

    public function index(ListTariffTypesRequest $request): AnonymousResourceCollection
    {
        return TariffTypeResource::collection(
            $request->paginate(TariffType::query()->with(self::RELATION))
        );
    }

    public function show(TariffType $tariffType): TariffTypeResource
    {
        return TariffTypeResource::make($tariffType->load(self::RELATION));
    }

    public function store(SaveTariffTypeRequest $request, SaveTariffType $save): JsonResponse
    {
        $tariffType = $save->handle($request->toColumns(), $request->componentInputs());

        return TariffTypeResource::make($tariffType)->response()->setStatusCode(201);
    }

    public function update(
        SaveTariffTypeRequest $request,
        TariffType $tariffType,
        SaveTariffType $save,
    ): TariffTypeResource {
        return TariffTypeResource::make(
            $save->handle($request->toColumns(), $request->componentInputs(), $tariffType)
        );
    }

    public function status(
        UpdateTariffTypeStatusRequest $request,
        TariffType $tariffType,
        SaveTariffType $save,
    ): TariffTypeResource {
        return TariffTypeResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], null, $tariffType));
    }

    public function destroy(TariffType $tariffType, DeleteTariffType $delete): Response
    {
        $delete->handle($tariffType);

        return response()->noContent();
    }
}
