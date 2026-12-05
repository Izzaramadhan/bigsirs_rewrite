<?php

namespace App\Actions\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class EmployeeReferences
{
    /**
     * Tabel SIMRS yang mereferensikan ref_pegawai.id beserta cara menandai baris aktifnya.
     *
     * @var array<string, array{columns: list<string>, marker: 'status'|'zero_date'|'none'}>
     */
    private const TABLES = [
        'tbl_user' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'assesment_ews' => ['columns' => ['id_pegawai'], 'marker' => 'status'],
        'assesment_nyeri' => ['columns' => ['id_perawat'], 'marker' => 'status'],
        'assesment_risiko_jatuh' => ['columns' => ['id_perawat'], 'marker' => 'status'],
        'edukasi_pasien_evaluasi' => ['columns' => ['id_pegawai'], 'marker' => 'status'],
        'formulir_general_consent' => ['columns' => ['id_pegawai'], 'marker' => 'status'],
        'screening_bunuh_diri' => ['columns' => ['id_pegawai'], 'marker' => 'status'],
        'tindakan_keperawatan' => ['columns' => ['id_pegawai'], 'marker' => 'status'],
        'formulir_transfer_pasien' => ['columns' => ['id_perawat_penerima', 'id_perawat_pengirim', 'id_petugas_pendamping'], 'marker' => 'none'],
        'trx_perencanaan_pemulangan' => ['columns' => ['id_perawat_bidan'], 'marker' => 'none'],
        'map_ref_tindakan_user' => ['columns' => ['id_aktor'], 'marker' => 'zero_date'],
        'procedure_employee' => ['columns' => ['employee_id'], 'marker' => 'none'],
        'ibs_durante_operasi' => ['columns' => ['id_perawat_asisten', 'id_perawat_instrument', 'id_perawat_sirkuler'], 'marker' => 'zero_date'],
        'ibs_laporan_operasi' => ['columns' => ['id_perawat', 'id_perawat_anestesi'], 'marker' => 'zero_date'],
        'ibs_laporan_post_operasi' => ['columns' => ['id_perawat'], 'marker' => 'zero_date'],
        'ibs_surgical_safety_checklist' => ['columns' => ['id_perawat_anestesi', 'id_perawat_intrumen', 'id_perawat_sirkuler'], 'marker' => 'zero_date'],
        'lgs_pengeluaran' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'trx_assesment_pra_operasi' => ['columns' => ['id_perawat'], 'marker' => 'zero_date'],
        'trx_catatan_keperawatan' => ['columns' => ['id_perawat'], 'marker' => 'zero_date'],
        'trx_checklist_keamanan_anestesi' => ['columns' => ['id_perawat_anestesi'], 'marker' => 'zero_date'],
        'trx_cppt' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'trx_histori_persalinan' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'trx_kia_identitas_bayi_baru_lahir' => ['columns' => ['id_bidan', 'id_perawat'], 'marker' => 'zero_date'],
        'trx_pemeriksaan_asessment_neonatal_rawat_inap_perawat' => ['columns' => ['id_perawat'], 'marker' => 'zero_date'],
        'trx_pemeriksaan_obgins_perawat' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'trx_pemeriksaan_obgins_perawat_igd' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'trx_pengawasan_pemulihan' => ['columns' => ['id_perawat_bangsal', 'id_perawat_ruang_pemulihan'], 'marker' => 'zero_date'],
        'trx_rekonsiliasi_obat' => ['columns' => ['id_petugas'], 'marker' => 'zero_date'],
        'trx_resep' => ['columns' => ['petugas_penyerahan_obat'], 'marker' => 'zero_date'],
        'trx_rujukan_eksternal' => ['columns' => ['petugas'], 'marker' => 'zero_date'],
        'trx_surgical_safety_checklist' => ['columns' => ['id_perawat_in', 'id_perawat_intrumen_out', 'id_perawat_sirkuler'], 'marker' => 'zero_date'],
        'trx_tindakan_luar' => ['columns' => ['id_pegawai'], 'marker' => 'zero_date'],
        'trx_triase' => ['columns' => ['petugas_penentu_kematian'], 'marker' => 'zero_date'],
        'trx_visit' => ['columns' => ['id_perawat'], 'marker' => 'zero_date'],
    ];

    /** Jalankan selama transaksi setelah baris pegawai dikunci. */
    public function exist(int $employeeId): bool
    {
        foreach (self::TABLES as $table => $spec) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = $spec['columns'];
            $query = DB::table($table)->where(static function (Builder $nested) use ($columns, $employeeId): void {
                foreach ($columns as $column) {
                    $nested->orWhere($column, $employeeId);
                }
            });

            match ($spec['marker']) {
                'status' => $query->where('status', ActiveFlag::Active->value),
                'zero_date' => NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate),
                'none' => null,
            };

            if ($query->lockForUpdate()->first([$columns[0]]) !== null) {
                return true;
            }
        }

        return false;
    }
}
