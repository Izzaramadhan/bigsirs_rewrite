<?php

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Actions\Pharmacy\GetPharmacyExamination;
use App\Actions\Pharmacy\GetPharmacyOrderHistory;
use App\Actions\Pharmacy\ListPharmacies;
use App\Actions\Pharmacy\SavePharmacyExamination;
use App\Http\Requests\Pharmacy\ListPharmaciesRequest;
use App\Http\Requests\Pharmacy\SavePharmacyExaminationRequest;
use App\Http\Resources\Pharmacy\PharmacyExaminationResource;
use App\Http\Resources\Pharmacy\PharmacyHistoryResource;
use App\Http\Resources\Pharmacy\PharmacyResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PharmacyController
{
    public function index(ListPharmaciesRequest $request, ListPharmacies $list): AnonymousResourceCollection
    {
        return PharmacyResource::collection($list->handle($request));
    }

    public function showExamination(int $order, Request $request, GetPharmacyExamination $action): PharmacyExaminationResource
    {
        /** @var User $actor */
        $actor = $request->user();

        return new PharmacyExaminationResource($action->handle($order, $actor));
    }

    public function updateExamination(
        int $order,
        SavePharmacyExaminationRequest $request,
        SavePharmacyExamination $action,
    ): PharmacyExaminationResource {
        /** @var User $actor */
        $actor = $request->user();

        return new PharmacyExaminationResource(
            $action->handle($order, $request->toExaminationPayload(), $actor, complete: false),
        );
    }

    public function complete(
        int $order,
        SavePharmacyExaminationRequest $request,
        SavePharmacyExamination $action,
    ): PharmacyExaminationResource {
        /** @var User $actor */
        $actor = $request->user();

        return new PharmacyExaminationResource(
            $action->handle($order, $request->toExaminationPayload(), $actor, complete: true),
        );
    }

    public function history(int $order, Request $request, GetPharmacyOrderHistory $action): AnonymousResourceCollection
    {
        /** @var User $actor */
        $actor = $request->user();

        return PharmacyHistoryResource::collection(
            $action->handle($order, $actor, (int) $request->integer('per_page', 10)),
        );
    }
}
