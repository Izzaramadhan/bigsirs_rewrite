<?php

namespace App\Actions\Examination;

use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use Illuminate\Support\Facades\DB;

final class SaveResume
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @param array<string, mixed> $payload */
    public function handle(int $visitId, array $payload): Visit
    {
        return DB::transaction(function () use ($visitId, $payload): Visit {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $now = now('Asia/Jakarta');
            $finalize = (bool) ($payload['finalize'] ?? false);

            $visit->id_penanganan_lanjutan = (int) $payload['follow_up_handling_id'];
            $visit->id_dokter = (int) $payload['doctor_id'];
            if (! empty($payload['paramedic_id'])) {
                $visit->id_perawat = (int) $payload['paramedic_id'];
            }
            $visit->kondisi_akhir_pasien = $payload['final_condition'];
            $visit->transportasi_pasien_pulang = $payload['discharge_transport'];
            $visit->transportasi_pasien_pulang_lain = $payload['discharge_transport_other'];
            $visit->edukasi_pasien_pulang = $payload['discharge_education'];
            $visit->alasan_rujuk_internal = $payload['internal_referral_reason'];
            $visit->persetujuan_surat_kontrol = (string) ($payload['control_letter_consent'] ?? 'tidak');

            if ($visit->waktu_mulai_periksa === null) {
                $visit->waktu_mulai_periksa = $now;
            }

            if ($finalize) {
                $this->finder->assertReadyToComplete(
                    $visit,
                    (string) ($payload['discharge_instruction'] ?? ''),
                    requireVerifiedResume: false,
                );
                $visit->status_dilayani = 'Ya';
                $visit->waktu_selesai_periksa = $now;
            } elseif (strtolower((string) ($visit->status_dilayani ?? 'tidak')) === 'tidak') {
                $visit->status_dilayani = 'Proses';
            }

            $visit->save();
            $this->finder->syncQueueServiceStatus($visit, markCalled: $finalize);

            $clinical = ClinicalExamination::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $clinical instanceof ClinicalExamination) {
                $clinical = new ClinicalExamination([
                    'id_visit' => $visit->id,
                    'status' => 1,
                    'created_at' => $now,
                ]);
            }

            $clinical->instruksi_pulang = $payload['discharge_instruction'] ?? '';
            if ($finalize) {
                $clinical->waktu_verifikasi_dpjp = $now;
            }
            $clinical->save();

            return $visit->load(VisitFinder::detailRelations());
        });
    }
}
