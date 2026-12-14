<?php

namespace App\Actions\Examination;

use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\SurgeryReport;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class SaveSurgeryReport
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'surgeon:id,id_mpi',
            'surgeon.person:id,nama',
            'anesthetist:id,id_mpi',
            'anesthetist.person:id,nama',
            'dpjp:id,id_mpi',
            'dpjp.person:id,nama',
            'assistant:id,id_mpi',
            'assistant.person:id,nama',
            'anesthesiaNurse:id,id_mpi',
            'anesthesiaNurse.person:id,nama',
            'nurse:id,id_mpi',
            'nurse.person:id,nama',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{report: SurgeryReport, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $payload, ?int $reportId = null): array
    {
        return DB::transaction(function () use ($visitId, $payload, $reportId): array {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($reportId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'surgery_report')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $replayedId = (int) ($existingKey->response_payload['report_id'] ?? 0);
                    $replayed = $replayedId > 0
                        ? SurgeryReport::query()->with(self::relations())->where('id_visit', $visit->id)->find($replayedId)
                        : null;
                    if ($replayed instanceof SurgeryReport) {
                        return ['report' => $replayed, 'idempotent_replay' => true];
                    }
                }
            }

            $existing = null;
            if ($reportId !== null) {
                $existing = SurgeryReport::query()
                    ->where('id_visit', $visit->id)
                    ->lockForUpdate()
                    ->find($reportId);

                if (! $existing instanceof SurgeryReport) {
                    throw (new ModelNotFoundException)->setModel(SurgeryReport::class, [$reportId]);
                }
            }

            $attrs = [
                'id_visit' => $visit->id,
                'id_ahli_bedah' => $payload['surgeon_id'],
                'id_asisten' => $payload['assistant_id'],
                'id_ahli_anestesi' => $payload['anesthetist_id'],
                'id_perawat_anestesi' => $payload['anesthesia_nurse_id'],
                'id_perawat' => $payload['nurse_id'],
                'id_dpjp' => $payload['dpjp_id'],
                'jenis_anestesi' => $payload['anesthesia_type'],
                'diagnosa_preoperasi' => $payload['pre_op_diagnosis'],
                'diagnosa_pascaoperasi' => $payload['post_op_diagnosis'],
                'komplikasi_operasi' => $payload['complications'],
                'jumlah_pendarahan' => $payload['bleeding_amount'],
                'macam_pembedahan' => $payload['surgery_grade'],
                'macam_operasi' => $payload['surgery_name'],
                'jaringan_yang_dieksisi_diinsisi' => $payload['excised_tissue'],
                'dikirim_untuk_pemeriksaan_ppa' => $payload['sent_to_pa'],
                'tanggal_operasi' => $payload['operation_date'],
                'lama_operasi' => $payload['duration_minutes'],
                'jam_mulai_operasi' => $payload['start_time'],
                'jam_selesai_operasi' => $payload['end_time'],
                'laporan_operasi' => $payload['findings'],
                'status' => 1,
            ];

            if ($existing instanceof SurgeryReport) {
                $existing->fill($attrs);
                $existing->save();
                $report = $existing;
            } else {
                $report = SurgeryReport::create([
                    ...$attrs,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }

            if ($reportId === null && $idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'surgery_report',
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => ['report_id' => $report->id],
                    'id_user' => auth()->id() !== null ? (int) auth()->id() : null,
                ]);
            }

            $this->finder->markVisitInProgress($visit);

            return [
                'report' => $report->load(self::relations()),
                'idempotent_replay' => false,
            ];
        });
    }
}
