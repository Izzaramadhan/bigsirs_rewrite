<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Icd10Code;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Diagnosis pasien per kunjungan (`trx_diagnosa`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property int $id_diagnosa
 * @property int|null $id_odontogram
 * @property string $kasus
 * @property string $group
 * @property string $kategori
 * @property string $catatan
 * @property int $status
 * @property string|null $keterangan
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property int|null $id_user
 * @property int|null $status_send_inacbg
 * @property string|null $jenis_diagnosis
 * @property string|null $kodefikasi
 * @property string|null $ihs_id
 * @property string|null $fhir_id
 * @property string $status_cetak
 * @property-read Visit|null $visit
 * @property-read Icd10Code|null $icd10
 */
#[Table('trx_diagnosa', timestamps: false)]
#[Fillable([
    'id_visit', 'id_diagnosa', 'id_odontogram', 'kasus', 'group',
    'kategori', 'catatan', 'status', 'keterangan', 'status_send_inacbg',
    'jenis_diagnosis', 'kodefikasi', 'ihs_id', 'fhir_id', 'status_cetak',
    'created_at',
])]
final class PatientDiagnosis extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'kasus' => 'Kasus Baru',
        'group' => 'umum',
        'kategori' => 'Sekunder',
        'catatan' => '',
        'status' => 1,
        'kodefikasi' => 'icd_10',
        'status_cetak' => 'tidak',
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_diagnosa' => 'integer',
            'id_odontogram' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'status_send_inacbg' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Icd10Code, $this> */
    public function icd10(): BelongsTo
    {
        return $this->belongsTo(Icd10Code::class, 'id_diagnosa')
            ->withArchived()
            ->withDeleted();
    }

    /** @return BelongsTo<Odontogram, $this> */
    public function odontogram(): BelongsTo
    {
        return $this->belongsTo(Odontogram::class, 'id_odontogram')->withDeleted();
    }
}
