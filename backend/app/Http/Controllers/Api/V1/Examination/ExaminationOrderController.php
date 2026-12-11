<?php

namespace App\Http\Controllers\Api\V1\Examination;

use App\Actions\Examination\DeleteLabOrder;
use App\Actions\Examination\DeletePrescriptionOrder;
use App\Actions\Examination\DeleteRadiologyOrder;
use App\Actions\Examination\SaveLabOrder;
use App\Actions\Examination\SavePrescriptionOrder;
use App\Actions\Examination\SaveRadiologyOrder;
use App\Actions\Examination\VisitFinder;
use App\Http\Requests\Examination\SaveLabOrderRequest;
use App\Http\Requests\Examination\SavePrescriptionOrderRequest;
use App\Http\Requests\Examination\SaveRadiologyOrderRequest;
use App\Http\Resources\Examination\LabOrderResource;
use App\Http\Resources\Examination\PrescriptionOrderResource;
use App\Http\Resources\Examination\RadiologyOrderResource;
use Illuminate\Http\JsonResponse;

final class ExaminationOrderController
{
    public function prescriptions(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, [
            'prescriptionOrders.details.compound',
            'prescriptionOrders.details.stockLog:id,id_gudang,id_lgs_faktur_detail,qty,harga_jual,status',
            'prescriptionOrders.details.stockLog.warehouse:id,kode,nama,status',
            'prescriptionOrders.details.stockLog.invoiceDetail:id,id_obat,ed,batch,status',
            'prescriptionOrders.details.stockLog.invoiceDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual,status',
            'prescriptionOrders.details.stockLog.invoiceDetail.medicine.unit:id,nama',
        ]);

        return response()->json([
            'data' => PrescriptionOrderResource::collection($visitRecord->prescriptionOrders),
        ]);
    }

    public function storePrescription(SavePrescriptionOrderRequest $request, int $visit, SavePrescriptionOrder $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload());

        return response()->json([
            'message' => 'Order resep berhasil disimpan.',
            'data' => PrescriptionOrderResource::make($result['order']),
        ], $result['idempotent_replay'] ? 200 : 201);
    }

    public function updatePrescription(SavePrescriptionOrderRequest $request, int $visit, int $prescription, SavePrescriptionOrder $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload(), $prescription);

        return response()->json([
            'message' => 'Order resep berhasil diperbarui.',
            'data' => PrescriptionOrderResource::make($result['order']),
        ]);
    }

    public function destroyPrescription(int $visit, int $prescription, DeletePrescriptionOrder $delete): JsonResponse
    {
        $delete->handle($visit, $prescription);

        return response()->json([
            'message' => 'Order resep berhasil dibatalkan.',
        ]);
    }

    public function labs(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, [
            'labOrders.details.group:id,nama,id_kategori_lab,harga,diskon,harga_jaspel,status',
            'labOrders.details.item:id,nama,satuan,status',
        ]);

        return response()->json([
            'data' => LabOrderResource::collection($visitRecord->labOrders),
        ]);
    }

    public function storeLab(SaveLabOrderRequest $request, int $visit, SaveLabOrder $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload());

        return response()->json([
            'message' => 'Order laboratorium berhasil disimpan.',
            'data' => LabOrderResource::make($result['order']),
        ], $result['idempotent_replay'] ? 200 : 201);
    }

    public function updateLab(SaveLabOrderRequest $request, int $visit, int $lab, SaveLabOrder $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload(), $lab);

        return response()->json([
            'message' => 'Order laboratorium berhasil diperbarui.',
            'data' => LabOrderResource::make($result['order']),
        ]);
    }

    public function destroyLab(int $visit, int $lab, DeleteLabOrder $delete): JsonResponse
    {
        $delete->handle($visit, $lab);

        return response()->json([
            'message' => 'Order laboratorium berhasil dibatalkan.',
        ]);
    }

    public function radiologies(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, [
            'radiologyOrders.details.group:id,id_kategori_rad,id_tipe_rad,nama,harga,harga_interpretasi,status',
            'radiologyOrders.details.group.category:id,nama,status',
            'radiologyOrders.details.group.type:id,nama,status',
        ]);

        return response()->json([
            'data' => RadiologyOrderResource::collection($visitRecord->radiologyOrders),
        ]);
    }

    public function storeRadiology(SaveRadiologyOrderRequest $request, int $visit, SaveRadiologyOrder $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload());

        return response()->json([
            'message' => 'Order radiologi berhasil disimpan.',
            'data' => RadiologyOrderResource::make($result['order']),
        ], $result['idempotent_replay'] ? 200 : 201);
    }

    public function updateRadiology(SaveRadiologyOrderRequest $request, int $visit, int $radiology, SaveRadiologyOrder $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload(), $radiology);

        return response()->json([
            'message' => 'Order radiologi berhasil diperbarui.',
            'data' => RadiologyOrderResource::make($result['order']),
        ]);
    }

    public function destroyRadiology(int $visit, int $radiology, DeleteRadiologyOrder $delete): JsonResponse
    {
        $delete->handle($visit, $radiology);

        return response()->json([
            'message' => 'Order radiologi berhasil dibatalkan.',
        ]);
    }
}
