<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Specialization;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jadwal operasi IBS per kunjungan (`trx_jadwal_operasi`). Memakai deleted_at = NULL.
 *
 * @property int $id
 * @property int|null $id_visit
 * @property int|null $id_bed
 * @property int|null $id_spesialisasi
 * @property CarbonInterface|null $waktu
 * @property int|null $terlaksana
 * @property string|null $kode_booking
 * @property string|null $jenis_tindakan
 * @property int|null $status
 * @property int|null $id_user
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int|null $id_poliklinik
 * @property-read Visit|null $visit
 * @property-read Bed|null $bed
 * @property-read Specialization|null $specialization
 * @property-read Polyclinic|null $polyclinic
 */
#[Table('trx_jadwal_operasi', timestamps: false)]
#[Fillable([
    'id_visit', 'id_bed', 'id_spesialisasi', 'waktu', 'terlaksana',
    'kode_booking', 'jenis_tindakan', 'status', 'id_poliklinik', 'created_at',
])]
final class SurgerySchedule extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_bed' => 'integer',
            'id_spesialisasi' => 'integer',
            'waktu' => 'datetime',
            'terlaksana' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'id_poliklinik' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Bed, $this> */
    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class, 'id_bed')->withDeleted();
    }

    /** @return BelongsTo<Specialization, $this> */
    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class, 'id_spesialisasi')->withDeleted();
    }

    /** @return BelongsTo<Polyclinic, $this> */
    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'id_poliklinik')->withDeleted();
    }
}
