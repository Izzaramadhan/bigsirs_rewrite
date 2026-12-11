<?php

namespace App\Http\Controllers\Api\V1\Examination;

use App\Actions\Examination\DeleteVisitProcedure;
use App\Actions\Examination\SaveVisitProcedure;
use App\Actions\Examination\VisitFinder;
use App\Http\Requests\Examination\SaveVisitProcedureRequest;
use App\Http\Resources\Examination\ProcedureOrderResource;
use App\Models\Examination\ProcedureOrder;
use Illuminate\Http\JsonResponse;

final class ExaminationProcedureController
{
    public function index(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, [
            'procedureOrders.procedure:id,kode,nama,satuan,harga,status',
            'procedureOrders.odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'procedureOrders.medicalFees.actor:id,id_mpi,id_jabatan,status',
            'procedureOrders.medicalFees.actor.person:id,nama',
            'procedureOrders.medicalFees.actor.position:id,jabatan',
            'procedureOrders.billingDetails:id,ref_id_trx_tindakan,status',
        ]);

        return response()->json([
            'data' => ProcedureOrderResource::collection($visitRecord->procedureOrders),
        ]);
    }

    public function store(SaveVisitProcedureRequest $request, int $visit, SaveVisitProcedure $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toColumns());
        $orders = $result['orders'];
        $status = $result['idempotent_replay'] ? 200 : 201;

        /** @var ProcedureOrder|null $first */
        $first = $orders->first();

        return response()->json([
            'message' => $orders->count() > 1
                ? 'Paket tindakan berhasil ditambahkan.'
                : 'Tindakan medis berhasil ditambahkan.',
            'data' => $orders->count() === 1 && $first !== null
                ? ProcedureOrderResource::make($first)
                : ProcedureOrderResource::collection($orders),
            'items' => ProcedureOrderResource::collection($orders),
        ], $status);
    }

    public function update(SaveVisitProcedureRequest $request, int $visit, int $procedure, SaveVisitProcedure $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toColumns(), $procedure);

        /** @var ProcedureOrder $updated */
        $updated = $result['orders']->firstOrFail();

        return response()->json([
            'message' => 'Tindakan medis berhasil diperbarui.',
            'data' => ProcedureOrderResource::make($updated),
        ]);
    }

    public function destroy(int $visit, int $procedure, DeleteVisitProcedure $delete): JsonResponse
    {
        $delete->handle($visit, $procedure);

        return response()->json([
            'message' => 'Tindakan medis berhasil dihapus.',
        ]);
    }
}
