<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\SurgeryReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SurgeryReportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var SurgeryReport $report */
        $report = $this->resource;

        $surgeonPerson = $report->relationLoaded('surgeon') ? $report->surgeon?->person : null;
        $anesthetistPerson = $report->relationLoaded('anesthetist') ? $report->anesthetist?->person : null;
        $dpjpPerson = $report->relationLoaded('dpjp') ? $report->dpjp?->person : null;
        $assistantPerson = $report->relationLoaded('assistant') ? $report->assistant?->person : null;
        $anesthesiaNursePerson = $report->relationLoaded('anesthesiaNurse') ? $report->anesthesiaNurse?->person : null;
        $nursePerson = $report->relationLoaded('nurse') ? $report->nurse?->person : null;

        $surgeonName = $surgeonPerson !== null ? (string) ($surgeonPerson->nama ?? '') : '';
        $anesthetistName = $anesthetistPerson !== null ? (string) ($anesthetistPerson->nama ?? '') : '';
        $dpjpName = $dpjpPerson !== null ? (string) ($dpjpPerson->nama ?? '') : '';
        $assistantName = $assistantPerson !== null ? (string) ($assistantPerson->nama ?? '') : '';
        $anesthesiaNurseName = $anesthesiaNursePerson !== null ? (string) ($anesthesiaNursePerson->nama ?? '') : '';
        $nurseName = $nursePerson !== null ? (string) ($nursePerson->nama ?? '') : '';

        return [
            'id' => $report->id,
            'visit_id' => $report->id_visit,
            'surgeon_id' => $report->id_ahli_bedah,
            'surgeon_name' => $surgeonName,
            'assistant_id' => $report->id_asisten,
            'assistant_name' => $assistantName,
            'anesthetist_id' => $report->id_ahli_anestesi,
            'anesthetist_name' => $anesthetistName,
            'anesthesia_nurse_id' => $report->id_perawat_anestesi,
            'anesthesia_nurse_name' => $anesthesiaNurseName,
            'nurse_id' => $report->id_perawat,
            'nurse_name' => $nurseName,
            'dpjp_id' => $report->id_dpjp,
            'dpjp_name' => $dpjpName,
            'anesthesia_type' => (string) ($report->jenis_anestesi ?? ''),
            'pre_op_diagnosis' => (string) ($report->diagnosa_preoperasi ?? ''),
            'post_op_diagnosis' => (string) ($report->diagnosa_pascaoperasi ?? ''),
            'complications' => (string) ($report->komplikasi_operasi ?? ''),
            'bleeding_amount' => (string) ($report->jumlah_pendarahan ?? ''),
            'surgery_grade' => $report->macam_pembedahan,
            'surgery_name' => (string) ($report->macam_operasi ?? ''),
            'excised_tissue' => (string) ($report->jaringan_yang_dieksisi_diinsisi ?? ''),
            'sent_to_pa' => $report->dikirim_untuk_pemeriksaan_ppa,
            'operation_date' => $report->tanggal_operasi?->format('Y-m-d'),
            'duration_minutes' => $report->lama_operasi,
            'start_time' => $report->jam_mulai_operasi,
            'end_time' => $report->jam_selesai_operasi,
            'findings' => (string) ($report->laporan_operasi ?? ''),
            'created_at' => $report->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
