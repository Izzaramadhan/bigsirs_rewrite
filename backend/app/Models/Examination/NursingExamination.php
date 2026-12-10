<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan asesmen keperawatan per kunjungan (`trx_pemeriksaan_keperawatan`).
 * Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property int|null $id_dpjp
 * @property int|null $id_dpjp_umum
 * @property string $ket_diagnosis_keperawatan
 * @property string $ket_rencana_tujuan
 * @property string $ket_rencana_intervensi
 * @property string|null $implementasi
 * @property CarbonInterface|null $waktu_selesai_general_asesmen
 * @property int $status
 * @property int $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property string $deleted_at
 * @property-read Visit|null $visit
 */
#[Table('trx_pemeriksaan_keperawatan', timestamps: false)]
#[Fillable([
    'id_visit', 'id_dpjp', 'id_dpjp_umum', 'id_diagnosis_keperawatan',
    'id_rencana_tujuan', 'id_rencana_intervensi', 'ket_diagnosis_keperawatan',
    'ket_rencana_tujuan', 'ket_rencana_intervensi', 'id_masalah_keperawatan',
    'waktu_selesai_general_asesmen', 'implementasi', 'status', 'created_at',
])]
final class NursingExamination extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'id_diagnosis_keperawatan' => 0,
        'id_rencana_tujuan' => 0,
        'id_rencana_intervensi' => 0,
        'ket_diagnosis_keperawatan' => '',
        'ket_rencana_tujuan' => '',
        'ket_rencana_intervensi' => '',
        'id_masalah_keperawatan' => 0,
        'status' => 1,
        'alat_iv_chateter' => 'tidak',
        'alat_ngt' => 'tidak',
        'alat_dc' => 'tidak',
        'alat_lain' => 'tidak',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_dpjp' => 'integer',
            'id_dpjp_umum' => 'integer',
            'id_diagnosis_keperawatan' => 'integer',
            'id_rencana_tujuan' => 'integer',
            'id_rencana_intervensi' => 'integer',
            'id_masalah_keperawatan' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'waktu_selesai_general_asesmen' => 'datetime',
        ];
    }

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }
}
