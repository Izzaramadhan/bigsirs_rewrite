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
 * Catatan odontogram kunjungan poli gigi (`trx_odontogram`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property string|null $no_gigi
 * @property int|null $id_status_gigi
 * @property string $kategori_gigi
 * @property string $asesmen
 * @property int $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property-read Visit|null $visit
 */
#[Table('trx_odontogram', timestamps: false)]
#[Fillable([
    'id_visit', 'no_gigi', 'id_status_gigi', 'akar_gigi', 'keterangan',
    'sondasi', 'ket_sondasi', 'perkusi', 'ket_perkusi', 'palpasi', 'ket_palpasi',
    'vitalitas', 'ket_vitalitas', 'kategori_gigi', 'pemeriksaan_subjektif',
    'pemeriksaan_objektif', 'asesmen', 'rencana_perawatan', 'masalah_medis',
    'status', 'created_at',
])]
final class Odontogram extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'akar_gigi' => 'Tidak',
        'keterangan' => '',
        'sondasi' => 'Negatif',
        'ket_sondasi' => '',
        'perkusi' => 'Negatif',
        'ket_perkusi' => '',
        'palpasi' => 'Negatif',
        'ket_palpasi' => '',
        'vitalitas' => 'Negatif',
        'ket_vitalitas' => '',
        'kategori_gigi' => '',
        'pemeriksaan_subjektif' => '',
        'pemeriksaan_objektif' => '',
        'asesmen' => '',
        'rencana_perawatan' => '',
        'masalah_medis' => '',
        'status' => 1,
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_status_gigi' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }
}
