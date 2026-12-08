<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ProcedurePackage\SaveProcedurePackage;
use App\Http\Requests\MasterData\ProcedurePackage\ListProcedurePackageOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\ProcedurePackageResource;
use App\Models\MasterData\ProcedurePackage;
use Illuminate\Http\JsonResponse;

final class ProcedurePackageOptionsController
{
    public function __invoke(ListProcedurePackageOptionsRequest $request): JsonResponse
    {
        $query = ProcedurePackage::query()
            ->with(SaveProcedurePackage::LIST_RELATIONS);

        return LookupCollection::response($request->paginate($query), ProcedurePackageResource::class, $request);
    }
}
