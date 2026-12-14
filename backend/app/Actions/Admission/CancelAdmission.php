<?php

namespace App\Actions\Admission;

use App\Enums\ActiveFlag;
use App\Models\Admission\Admission;
use App\Models\Admission\AdmissionAuditLog;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingPayment;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\LabOrder;
use App\Models\Examination\MidwiferyAssessment;
use App\Models\Examination\NursingExamination;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\PatientIcd9;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\RadiologyOrder;
use App\Models\Examination\SurgeryReport;
use App\Models\Examination\SurgerySchedule;
use App\Models\Examination\VitalSign;
use App\Models\Examination\VkProcedureLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CancelAdmission
{
    public function __construct(private readonly QueueNumberAllocator $allocator) {}

    public function handle(int $admissionId, ?string $reason = null): void
    {
        $trimmedReason = trim((string) ($reason ?? ''));
        if (mb_strlen($trimmedReason) < 3) {
            throw ValidationException::withMessages([
                'reason' => ['Alasan pembatalan admisi wajib diisi minimal 3 karakter (BR-12).'],
            ]);
        }

        $this->allocator->withLock(function () use ($admissionId, $trimmedReason): void {
            DB::transaction(function () use ($admissionId, $trimmedReason): void {
                $admission = Admission::query()
                    ->whereKey($admissionId)
                    ->lockForUpdate()
                    ->first();

                if (! $admission instanceof Admission) {
                    throw new NotFoundHttpException('Data admisi tidak ditemukan.');
                }

                $visits = Visit::query()
                    ->where('id_admisi', $admission->id)
                    ->lockForUpdate()
                    ->get();

                $hasActiveAdmissionBilling = Billing::query()
                    ->where('id_admisi', $admission->id)
                    ->where('status', '1')
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveAdmissionBilling) {
                    throw ValidationException::withMessages([
                        'admission' => ['Admisi tidak dapat dibatalkan karena masih memiliki tagihan aktif pada kunjungan terkait.'],
                    ]);
                }

                foreach ($visits as $visit) {
                    if (! $visit->canCancel() || $this->hasClinicalOrBillingActivity($visit)) {
                        throw ValidationException::withMessages([
                            'admission' => ['Admisi tidak dapat dibatalkan karena pasien sudah dalam pelayanan atau memiliki data pemeriksaan/farmasi/billing aktif.'],
                        ]);
                    }
                }

                $admission->update([
                    'status' => ActiveFlag::Inactive,
                    'alasan_aps' => $trimmedReason,
                ]);
                $admission->delete();

                $firstVisit = $visits->first();
                AdmissionAuditLog::create([
                    'id_admisi' => $admission->id,
                    'id_visit' => $firstVisit instanceof Visit ? $firstVisit->id : 0,
                    'id_user' => Auth::id(),
                    'action' => 'cancel',
                    'reason' => $trimmedReason,
                    'changes' => [
                        'status' => ['from' => 'Aktif', 'to' => 'Batal'],
                    ],
                ]);

                $hasActiveAdmissionBilling = Billing::query()
                    ->where('id_admisi', $admission->id)
                    ->where('status', '1')
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveAdmissionBilling) {
                    throw ValidationException::withMessages([
                        'admission' => ['Admisi tidak dapat dibatalkan karena masih memiliki tagihan aktif pada kunjungan terkait.'],
                    ]);
                }

                foreach ($visits as $visit) {
                    $visit->update(['status' => 0]);
                    $visit->delete();
                }

                $queues = Queue::query()
                    ->where('id_admisi', $admission->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($queues as $queue) {
                    $queue->update(['status' => ActiveFlag::Inactive]);
                    $queue->delete();
                }
            });
        });
    }

    private function hasClinicalOrBillingActivity(Visit $visit): bool
    {
        $visitId = $visit->id;

        return VitalSign::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || ClinicalExamination::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || NursingExamination::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || MidwiferyAssessment::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || PatientDiagnosis::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || PatientIcd9::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || ProcedureOrder::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || PrescriptionOrder::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || LabOrder::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || RadiologyOrder::query()->where('id_visit', $visitId)->where('status', '1')->lockForUpdate()->exists()
            || SurgerySchedule::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || VkProcedureLog::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || SurgeryReport::query()->where('id_visit', $visitId)->where('status', 1)->lockForUpdate()->exists()
            || Billing::query()->where('id_visit', $visitId)->where('status', '1')->lockForUpdate()->exists()
            || Billing::query()->where('id_admisi', $visit->id_admisi)->where('status', '1')->lockForUpdate()->exists()
            || BillingPayment::query()->where('id_visit', $visitId)->where('status', BillingPayment::STATUS_POSTED)->lockForUpdate()->exists();
    }
}
