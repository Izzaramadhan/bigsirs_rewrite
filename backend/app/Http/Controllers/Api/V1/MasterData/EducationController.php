<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Education\DeleteEducation;
use App\Actions\MasterData\Education\SaveEducation;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Education\ListEducationsRequest;
use App\Http\Requests\MasterData\Education\SaveEducationRequest;
use App\Http\Requests\MasterData\Education\UpdateEducationStatusRequest;
use App\Http\Resources\MasterData\EducationResource;
use App\Models\MasterData\Education;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class EducationController
{
    public function index(ListEducationsRequest $request): AnonymousResourceCollection
    {
        return EducationResource::collection($request->paginate(Education::query()));
    }

    public function show(Education $education): EducationResource
    {
        return EducationResource::make($education);
    }

    public function store(SaveEducationRequest $request, SaveEducation $save): JsonResponse
    {
        $education = $save->handle($request->toColumns());

        return EducationResource::make($education)->response()->setStatusCode(201);
    }

    public function update(SaveEducationRequest $request, Education $education, SaveEducation $save): EducationResource
    {
        return EducationResource::make($save->handle($request->toColumns(), $education));
    }

    public function status(UpdateEducationStatusRequest $request, Education $education, SaveEducation $save): EducationResource
    {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return EducationResource::make($save->handle(['pendidikan' => $education->pendidikan, 'status' => $status], $education));
    }

    public function destroy(Education $education, DeleteEducation $delete): Response
    {
        $delete->handle($education);

        return response()->noContent();
    }
}
