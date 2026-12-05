<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Guarantor\DeleteGuarantor;
use App\Actions\MasterData\Guarantor\SaveGuarantor;
use App\Http\Requests\MasterData\Guarantor\ListGuarantorsRequest;
use App\Http\Requests\MasterData\Guarantor\SaveGuarantorRequest;
use App\Http\Requests\MasterData\Guarantor\UpdateGuarantorStatusRequest;
use App\Http\Resources\MasterData\GuarantorResource;
use App\Models\MasterData\Guarantor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class GuarantorController
{
    public function index(ListGuarantorsRequest $request): AnonymousResourceCollection
    {
        return GuarantorResource::collection($request->paginate(Guarantor::query()));
    }

    public function show(Guarantor $guarantor): GuarantorResource
    {
        return GuarantorResource::make($guarantor);
    }

    public function store(SaveGuarantorRequest $request, SaveGuarantor $save): JsonResponse
    {
        $guarantor = $save->handle($request->toColumns());

        return GuarantorResource::make($guarantor)->response()->setStatusCode(201);
    }

    public function update(SaveGuarantorRequest $request, Guarantor $guarantor, SaveGuarantor $save): GuarantorResource
    {
        return GuarantorResource::make($save->handle($request->toColumns(), $guarantor));
    }

    public function status(UpdateGuarantorStatusRequest $request, Guarantor $guarantor, SaveGuarantor $save): GuarantorResource
    {
        return GuarantorResource::make($save->handle([
            'jenis_asuransi' => $guarantor->jenis_asuransi,
            'pemerintah' => $guarantor->pemerintah,
            'id_inacbg' => $guarantor->id_inacbg,
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $guarantor));
    }

    public function destroy(Guarantor $guarantor, DeleteGuarantor $delete): Response
    {
        $delete->handle($guarantor);

        return response()->noContent();
    }
}
