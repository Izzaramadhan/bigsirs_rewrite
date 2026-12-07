<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Icd10Code\DeleteIcd10Code;
use App\Actions\MasterData\Icd10Code\SaveIcd10Code;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Icd10Code\ListIcd10CodesRequest;
use App\Http\Requests\MasterData\Icd10Code\SaveIcd10CodeRequest;
use App\Http\Requests\MasterData\Icd10Code\UpdateIcd10CodeStatusRequest;
use App\Http\Resources\MasterData\Icd10CodeResource;
use App\Models\MasterData\Icd10Code;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class Icd10CodeController
{
    public function index(ListIcd10CodesRequest $request): AnonymousResourceCollection
    {
        return Icd10CodeResource::collection($request->paginate(Icd10Code::query()));
    }

    public function show(Icd10Code $icd10): Icd10CodeResource
    {
        return Icd10CodeResource::make($icd10);
    }

    public function store(SaveIcd10CodeRequest $request, SaveIcd10Code $save): JsonResponse
    {
        $icd10 = $save->handle($request->toColumns());

        return Icd10CodeResource::make($icd10)->response()->setStatusCode(201);
    }

    public function update(
        SaveIcd10CodeRequest $request,
        Icd10Code $icd10,
        SaveIcd10Code $save,
    ): Icd10CodeResource {
        return Icd10CodeResource::make($save->handle($request->toColumns(), $icd10));
    }

    public function status(
        UpdateIcd10CodeStatusRequest $request,
        Icd10Code $icd10,
        SaveIcd10Code $save,
    ): Icd10CodeResource {
        return Icd10CodeResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $icd10));
    }

    public function destroy(Icd10Code $icd10, DeleteIcd10Code $delete): Response
    {
        $delete->handle($icd10);

        return response()->noContent();
    }
}
