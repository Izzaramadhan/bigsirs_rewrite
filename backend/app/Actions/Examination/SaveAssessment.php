<?php

namespace App\Actions\Examination;

use Illuminate\Support\Facades\DB;

/**
 * Menyimpan tanda vital dan asesmen klinis secara atomik dalam satu transaksi database.
 * Kegagalan validasi/otorisasi peran pada salah satu bagian akan membatalkan seluruh perubahan.
 */
final class SaveAssessment
{
    public function __construct(
        private readonly VisitFinder $finder,
        private readonly SaveVitals $saveVitals,
        private readonly SaveClinicalAssessment $saveClinical,
        private readonly GetExaminationDetail $detail,
    ) {}

    /**
     * @param  array<string, mixed>  $vitalColumns
     * @param  array<string, mixed>  $clinicalColumns
     * @return array<string, mixed>
     */
    public function handle(int $visitId, bool $hasVitals, array $vitalColumns, array $clinicalColumns): array
    {
        DB::transaction(function () use ($visitId, $hasVitals, $vitalColumns, $clinicalColumns): void {
            $visit = $this->finder->findOrFail($visitId, ['admission.patient.person'], lock: true);
            $this->finder->assertServiceEditable($visit);

            if ($hasVitals) {
                $this->saveVitals->writeForVisit($visit, $vitalColumns);
            }

            $this->saveClinical->writeForVisit($visit, $clinicalColumns);
        });

        return $this->detail->handle($visitId);
    }
}
