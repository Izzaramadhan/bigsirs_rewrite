<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Icd9Cm\DeleteIcd9Cm;
use App\Actions\MasterData\Icd9Cm\SaveIcd9Cm;
use App\Http\Requests\MasterData\Icd9Cm\ListIcd9CmsRequest;
use App\Http\Requests\MasterData\Icd9Cm\SaveIcd9CmRequest;
use App\Http\Requests\MasterData\Icd9Cm\UpdateIcd9CmStatusRequest;
use App\Http\Resources\MasterData\Icd9CmResource;
use App\Models\MasterData\Icd9Cm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class Icd9CmController
{
    public function index(ListIcd9CmsRequest $request): AnonymousResourceCollection
    {
        return Icd9CmResource::collection($request->paginate(Icd9Cm::query()));
    }

    public function show(Icd9Cm $icd9Cm): Icd9CmResource
    {
        return Icd9CmResource::make($icd9Cm);
    }

    public function store(SaveIcd9CmRequest $request, SaveIcd9Cm $save): JsonResponse
    {
        $icd9Cm = $save->handle($request->toColumns());

        return Icd9CmResource::make($icd9Cm)->response()->setStatusCode(201);
    }

    public function update(
        SaveIcd9CmRequest $request,
        Icd9Cm $icd9Cm,
        SaveIcd9Cm $save,
    ): Icd9CmResource {
        return Icd9CmResource::make($save->handle($request->toColumns(), $icd9Cm));
    }

    public function status(
        UpdateIcd9CmStatusRequest $request,
        Icd9Cm $icd9Cm,
        SaveIcd9Cm $save,
    ): Icd9CmResource {
        return Icd9CmResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $icd9Cm));
    }

    public function destroy(Icd9Cm $icd9Cm, DeleteIcd9Cm $delete): Response
    {
        $delete->handle($icd9Cm);

        return response()->noContent();
    }
}
