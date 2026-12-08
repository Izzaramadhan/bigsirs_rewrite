<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\MedicinePackage\DeleteMedicinePackage;
use App\Actions\MasterData\MedicinePackage\SaveMedicinePackage;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\MedicinePackage\ListMedicinePackagesRequest;
use App\Http\Requests\MasterData\MedicinePackage\SaveMedicinePackageRequest;
use App\Http\Requests\MasterData\MedicinePackage\UpdateMedicinePackageStatusRequest;
use App\Http\Resources\MasterData\MedicinePackageResource;
use App\Models\MasterData\MedicinePackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MedicinePackageController
{
    public function index(ListMedicinePackagesRequest $request): AnonymousResourceCollection
    {
        return MedicinePackageResource::collection(
            $request->paginate(MedicinePackage::query()->with(SaveMedicinePackage::RELATIONS))
        );
    }

    public function show(MedicinePackage $medicinePackage): MedicinePackageResource
    {
        return MedicinePackageResource::make($medicinePackage->load(SaveMedicinePackage::RELATIONS));
    }

    public function store(SaveMedicinePackageRequest $request, SaveMedicinePackage $save): JsonResponse
    {
        $package = $save->handle($request->toColumns(), $request->itemInputs());

        return MedicinePackageResource::make($package)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicinePackageRequest $request,
        MedicinePackage $medicinePackage,
        SaveMedicinePackage $save,
    ): MedicinePackageResource {
        return MedicinePackageResource::make(
            $save->handle(
                $request->toColumns(),
                $request->itemInputs(),
                $medicinePackage,
                $request->itemChangesInput(),
                $request->expectedVersion(),
            )
        );
    }

    public function status(
        UpdateMedicinePackageStatusRequest $request,
        MedicinePackage $medicinePackage,
        SaveMedicinePackage $save,
    ): MedicinePackageResource {
        return MedicinePackageResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], null, $medicinePackage));
    }

    public function destroy(MedicinePackage $medicinePackage, DeleteMedicinePackage $delete): Response
    {
        $delete->handle($medicinePackage);

        return response()->noContent();
    }
}
