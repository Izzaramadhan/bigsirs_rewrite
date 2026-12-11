<?php

namespace App\Actions\Examination;

use App\Models\Examination\PatientDiagnosis;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeletePatientDiagnosis
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $diagnosisId): void
    {
        DB::transaction(function () use ($visitId, $diagnosisId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $diagnosis = PatientDiagnosis::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey($diagnosisId)
                ->lockForUpdate()
                ->first();

            if (! $diagnosis instanceof PatientDiagnosis) {
                throw (new ModelNotFoundException)->setModel(PatientDiagnosis::class, [$diagnosisId]);
            }

            if (($diagnosis->status_send_inacbg !== null && (int) $diagnosis->status_send_inacbg !== 0)
                || trim((string) ($diagnosis->ihs_id ?? '')) !== ''
                || trim((string) ($diagnosis->fhir_id ?? '')) !== '') {
                throw ValidationException::withMessages([
                    'diagnosis_id' => ['Diagnosis sudah terkirim ke integrasi (IHS/FHIR/INA-CBG) dan tidak dapat diarsipkan/dihapus.'],
                ]);
            }

            $diagnosis->status = 0;
            $diagnosis->save();
            $diagnosis->delete();
        });
    }
}
