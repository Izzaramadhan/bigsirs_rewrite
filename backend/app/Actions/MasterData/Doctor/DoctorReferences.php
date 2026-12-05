<?php

namespace App\Actions\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DoctorReferences
{
    /**
     * Tabel SIMRS yang mereferensikan ref_dokter.id beserta cara menandai baris aktifnya.
     *
     * @var array<string, array{columns: list<string>, marker: 'status'|'status_and_zero_date'|'zero_date'|'none'}>
     */
    private const TABLES = [
        'trx_jadwal_dokter' => ['columns' => ['id_dokter'], 'marker' => 'status'],
        'trx_jadwal_dokter_igd' => ['columns' => ['id_dokter'], 'marker' => 'status_and_zero_date'],
        'formulir_mpp' => ['columns' => ['id_dokter'], 'marker' => 'status'],
        'formulir_transfer_pasien' => ['columns' => ['id_dokter'], 'marker' => 'none'],
        'trx_perencanaan_pemulangan' => ['columns' => ['kontrol_id_dokter'], 'marker' => 'none'],
        'trx_visit' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_antrian' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_pendaftaran_online' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_admisi' => ['columns' => ['id_dokter_kontrol'], 'marker' => 'zero_date'],
        'trx_cppt' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'map_koas_dpjp' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_lab' => ['columns' => ['dokter_pengirim', 'dokter_lab'], 'marker' => 'zero_date'],
        'trx_rad' => ['columns' => ['dokter_pengirim', 'dokter_rad'], 'marker' => 'zero_date'],
        'trx_resep' => ['columns' => ['dokter_pengirim'], 'marker' => 'zero_date'],
        'trx_resep_diberikan' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_konsultasi_dpjp' => ['columns' => ['dokter_penerima'], 'marker' => 'zero_date'],
        'trx_ringkasan_masuk_keluar' => ['columns' => ['dokter_jaga', 'dokter_merawat', 'dokter_ahli'], 'marker' => 'zero_date'],
        'trx_surgical_safety_checklist' => ['columns' => ['id_dokter_operator_in', 'id_dokter_operator_out'], 'marker' => 'zero_date'],
        'trx_assesment_pra_operasi' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_checklist_keamanan_anestesi' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_kia_identitas_bayi_baru_lahir' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_pemeriksaan_asessment_neonatal_rawat_inap' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_pemeriksaan_obgins_dokter' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_pemeriksaan_obgins_dokter_igd' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'trx_pengawasan_pemulihan' => ['columns' => ['id_dokter_ruang_pemulihan'], 'marker' => 'zero_date'],
        'trx_persalinan_kala_v' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'ibs_assesment_praoperasi_penandaan_lokasi' => ['columns' => ['id_dokter_operator'], 'marker' => 'zero_date'],
        'ibs_assesment_prasedasi' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'ibs_durante_operasi' => ['columns' => ['id_dokter', 'id_dokter_operator'], 'marker' => 'zero_date'],
        'ibs_laporan_anestesi' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'ibs_pra_induksi' => ['columns' => ['id_dokter_operator', 'id_dokter_anestesi'], 'marker' => 'zero_date'],
        'ibs_rekaman_asuhan_keperawatan_perioperatif' => ['columns' => ['id_dokter'], 'marker' => 'zero_date'],
        'ibs_surgical_safety_checklist' => ['columns' => ['id_dokter_operator', 'id_dokter_anestesi'], 'marker' => 'zero_date'],
    ];

    /** Jalankan selama transaksi setelah baris dokter dikunci. */
    public function exist(int $doctorId): bool
    {
        foreach (self::TABLES as $table => $spec) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = $spec['columns'];
            $query = DB::table($table)->where(static function (Builder $nested) use ($columns, $doctorId): void {
                foreach ($columns as $column) {
                    $nested->orWhere($column, $doctorId);
                }
            });

            match ($spec['marker']) {
                'status' => $query->where('status', ActiveFlag::Active->value),
                'status_and_zero_date' => $this->constrainStatusAndZeroDate($query, $table),
                'zero_date' => NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate),
                'none' => null,
            };

            if ($query->lockForUpdate()->first([$columns[0]]) !== null) {
                return true;
            }
        }

        return false;
    }

    private function constrainStatusAndZeroDate(Builder $query, string $table): void
    {
        if (Schema::hasColumn($table, 'status')) {
            $query->where('status', 1);
        }

        if (Schema::hasColumn($table, 'deleted_at')) {
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);
        }
    }
}
