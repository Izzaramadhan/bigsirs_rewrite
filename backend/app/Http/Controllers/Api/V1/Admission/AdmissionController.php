<?php

namespace App\Http\Controllers\Api\V1\Admission;

use App\Actions\Admission\CancelAdmission;
use App\Actions\Admission\GetAdmissionDetail;
use App\Actions\Admission\ListAdmissions;
use App\Actions\Admission\QueueNumberAllocator;
use App\Actions\Admission\SaveAdmission;
use App\Actions\Admission\UpdateAdmission;
use App\Http\Requests\Admission\CancelAdmissionRequest;
use App\Http\Requests\Admission\ListAdmissionsRequest;
use App\Http\Requests\Admission\StoreAdmissionRequest;
use App\Http\Requests\Admission\UpdateAdmissionRequest;
use App\Http\Resources\Admission\AdmissionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class AdmissionController
{
    public function index(ListAdmissionsRequest $request, ListAdmissions $list): AnonymousResourceCollection
    {
        return AdmissionResource::collection($list->handle($request));
    }

    public function nextQueue(Request $request, QueueNumberAllocator $allocator): JsonResponse
    {
        $validated = $request->validate([
            'polyclinic_id' => ['required', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['date'] ?? now('Asia/Jakarta')->format('Y-m-d');
        $polyclinicId = (int) $validated['polyclinic_id'];

        return response()->json([
            'data' => [
                'polyclinic_id' => $polyclinicId,
                'date' => $date,
                'next_queue_number' => $allocator->nextNumber($polyclinicId, $date),
            ],
        ]);
    }

    public function store(StoreAdmissionRequest $request, SaveAdmission $save): JsonResponse
    {
        $result = $save->handle($request->toPayload());

        return AdmissionResource::make($result['admission'])
            ->response()
            ->setStatusCode($result['replayed'] ? 200 : 201);
    }

    public function show(int $admission, GetAdmissionDetail $getDetail): AdmissionResource
    {
        return AdmissionResource::make($getDetail->handle($admission));
    }

    public function update(UpdateAdmissionRequest $request, int $admission, UpdateAdmission $update): AdmissionResource
    {
        return AdmissionResource::make($update->handle($admission, $request->toPayload()));
    }

    public function cancel(CancelAdmissionRequest $request, int $admission, CancelAdmission $cancel): Response
    {
        $cancel->handle($admission, $request->validated('reason'));

        return response()->noContent();
    }

    public function destroy(CancelAdmissionRequest $request, int $admission, CancelAdmission $cancel): Response
    {
        $cancel->handle($admission, $request->validated('reason'));

        return response()->noContent();
    }
}
