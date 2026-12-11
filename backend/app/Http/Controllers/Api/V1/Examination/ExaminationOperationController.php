<?php

namespace App\Http\Controllers\Api\V1\Examination;

use App\Actions\Billing\GetBillingDetail;
use App\Actions\Examination\DeleteSurgeryReport;
use App\Actions\Examination\DeleteSurgerySchedule;
use App\Actions\Examination\DeleteVkProcedureLog;
use App\Actions\Examination\GetExaminationDetail;
use App\Actions\Examination\SaveResume;
use App\Actions\Examination\SaveSurgeryReport;
use App\Actions\Examination\SaveSurgerySchedule;
use App\Actions\Examination\SaveVkProcedureLog;
use App\Actions\Examination\VisitFinder;
use App\Http\Requests\Examination\SaveResumeRequest;
use App\Http\Requests\Examination\SaveSurgeryReportRequest;
use App\Http\Requests\Examination\SaveSurgeryScheduleRequest;
use App\Http\Requests\Examination\SaveVkProcedureLogRequest;
use App\Http\Resources\Billing\BillingDetailResource;
use App\Http\Resources\Examination\ExaminationDetailResource;
use App\Http\Resources\Examination\SurgeryReportResource;
use App\Http\Resources\Examination\SurgeryScheduleResource;
use App\Http\Resources\Examination\VkProcedureLogResource;
use Illuminate\Http\JsonResponse;

final class ExaminationOperationController
{
    public function schedules(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, array_map(
            static fn (string $rel): string => 'surgerySchedules.'.$rel,
            SaveSurgerySchedule::relations(),
        ));

        return response()->json([
            'data' => SurgeryScheduleResource::collection($visitRecord->surgerySchedules),
        ]);
    }

    public function storeSchedule(SaveSurgeryScheduleRequest $request, int $visit, SaveSurgerySchedule $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload());

        return response()->json([
            'message' => 'Jadwal operasi IBS berhasil disimpan.',
            'data' => SurgeryScheduleResource::make($result['schedule']),
        ], $result['idempotent_replay'] ? 200 : 201);
    }

    public function updateSchedule(SaveSurgeryScheduleRequest $request, int $visit, int $schedule, SaveSurgerySchedule $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload(), $schedule);

        return response()->json([
            'message' => 'Jadwal operasi IBS berhasil diperbarui.',
            'data' => SurgeryScheduleResource::make($result['schedule']),
        ]);
    }

    public function destroySchedule(int $visit, int $schedule, DeleteSurgerySchedule $delete): JsonResponse
    {
        $delete->handle($visit, $schedule);

        return response()->json([
            'message' => 'Jadwal operasi IBS berhasil dibatalkan.',
        ]);
    }

    public function vkLogs(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, array_map(
            static fn (string $rel): string => 'vkProcedureLogs.'.$rel,
            SaveVkProcedureLog::relations(),
        ));

        return response()->json([
            'data' => VkProcedureLogResource::collection($visitRecord->vkProcedureLogs),
        ]);
    }

    public function storeVkLog(SaveVkProcedureLogRequest $request, int $visit, SaveVkProcedureLog $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload());

        return response()->json([
            'message' => 'Catatan tindakan VK berhasil disimpan.',
            'data' => VkProcedureLogResource::make($result['log']),
        ], $result['idempotent_replay'] ? 200 : 201);
    }

    public function updateVkLog(SaveVkProcedureLogRequest $request, int $visit, int $vkLog, SaveVkProcedureLog $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload(), $vkLog);

        return response()->json([
            'message' => 'Catatan tindakan VK berhasil diperbarui.',
            'data' => VkProcedureLogResource::make($result['log']),
        ]);
    }

    public function destroyVkLog(int $visit, int $vkLog, DeleteVkProcedureLog $delete): JsonResponse
    {
        $delete->handle($visit, $vkLog);

        return response()->json([
            'message' => 'Catatan tindakan VK berhasil dihapus.',
        ]);
    }

    public function reports(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, array_map(
            static fn (string $rel): string => 'surgeryReports.'.$rel,
            SaveSurgeryReport::relations(),
        ));

        return response()->json([
            'data' => SurgeryReportResource::collection($visitRecord->surgeryReports),
        ]);
    }

    public function storeReport(SaveSurgeryReportRequest $request, int $visit, SaveSurgeryReport $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload());

        return response()->json([
            'message' => 'Laporan operasi berhasil disimpan.',
            'data' => SurgeryReportResource::make($result['report']),
        ], $result['idempotent_replay'] ? 200 : 201);
    }

    public function updateReport(SaveSurgeryReportRequest $request, int $visit, int $report, SaveSurgeryReport $save): JsonResponse
    {
        $result = $save->handle($visit, $request->toPayload(), $report);

        return response()->json([
            'message' => 'Laporan operasi berhasil diperbarui.',
            'data' => SurgeryReportResource::make($result['report']),
        ]);
    }

    public function destroyReport(int $visit, int $report, DeleteSurgeryReport $delete): JsonResponse
    {
        $delete->handle($visit, $report);

        return response()->json([
            'message' => 'Laporan operasi berhasil dihapus.',
        ]);
    }

    public function saveResume(SaveResumeRequest $request, int $visit, SaveResume $saveResume, GetExaminationDetail $getDetail): JsonResponse
    {
        $payload = $request->toPayload();
        $saveResume->handle($visit, $payload);
        $detail = $getDetail->handle($visit);

        return response()->json([
            'message' => $payload['finalize']
                ? 'Resume medis berhasil disimpan dan pelayanan kunjungan difinalisasi.'
                : 'Draf resume medis berhasil disimpan.',
            'data' => ExaminationDetailResource::make($detail),
        ]);
    }

    public function billingSummary(int $visit, GetBillingDetail $getBilling): BillingDetailResource
    {
        return BillingDetailResource::make($getBilling->handle(
            visitId: $visit,
            outpatientOnly: false,
            readOnlyContext: true,
        ));
    }
}
