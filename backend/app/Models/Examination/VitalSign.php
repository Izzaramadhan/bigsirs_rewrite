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
 * Tanda-tanda vital & antropometri per kunjungan (`trx_vital_sign`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property int|null $id_trx_bed
 * @property float $sistole
 * @property float $diastole
 * @property string|null $nilai_tensi
 * @property float $nadi
 * @property float $pernafasan
 * @property float $spo2
 * @property float $suhu
 * @property float $berat_badan
 * @property float $tinggi_badan
 * @property string $imt
 * @property string $gol_darah
 * @property string $keluhan
 * @property string $temuan
 * @property string|null $keterangan
 * @property string $group
 * @property float|null $skor_gcs
 * @property float|null $lingkar_pinggang
 * @property float|null $lingkar_kepala
 * @property int $status
 * @property int $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property string $deleted_at
 * @property-read Visit|null $visit
 */
#[Table('trx_vital_sign', timestamps: false)]
#[Fillable([
    'id_visit', 'id_trx_bed', 'sistole', 'diastole', 'nilai_tensi', 'nadi',
    'pernafasan', 'spo2', 'suhu', 'berat_badan', 'tinggi_badan', 'imt',
    'gol_darah', 'keluhan', 'temuan', 'keterangan', 'group', 'eye', 'voice',
    'motor', 'jam_dilayani', 'status', 'skor_gcs', 'lingkar_pinggang',
    'lingkar_kepala', 'created_at', 'create_time_stamp',
])]
final class VitalSign extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'sistole' => 0,
        'diastole' => 0,
        'nadi' => 0,
        'pernafasan' => 0,
        'spo2' => 0,
        'suhu' => 0,
        'berat_badan' => 0,
        'tinggi_badan' => 0,
        'imt' => '-',
        'gol_darah' => '-',
        'keluhan' => '',
        'temuan' => '',
        'group' => 'ranap',
        'status' => 1,
        'status_cetak_ttv' => 'tidak',
        'status_cetak_antropometri' => 'tidak',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_trx_bed' => 'integer',
            'sistole' => 'float',
            'diastole' => 'float',
            'nadi' => 'float',
            'pernafasan' => 'float',
            'spo2' => 'float',
            'suhu' => 'float',
            'berat_badan' => 'float',
            'tinggi_badan' => 'float',
            'skor_gcs' => 'float',
            'lingkar_pinggang' => 'float',
            'lingkar_kepala' => 'float',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'create_time_stamp' => 'datetime',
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
