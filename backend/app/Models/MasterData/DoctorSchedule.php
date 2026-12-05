<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel trx_jadwal_dokter memakai deleted_at DEFAULT CURRENT_TIMESTAMP di skema SIMRS,
 * sehingga baris aktif ditandai oleh kolom status = '1'.
 *
 * @property int $id
 * @property int|null $id_dokter
 * @property string $hari_praktik
 * @property string|null $jam_mulai
 * @property string|null $jam_selesai
 * @property int|null $id_poliklinik
 * @property ActiveFlag $status
 * @property int|null $index_hari
 * @property int|null $kuota_online
 * @property bool $libur
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property CarbonInterface $deleted_at
 * @property-read Doctor|null $doctor
 * @property-read Polyclinic|null $polyclinic
 */
#[Table('trx_jadwal_dokter', timestamps: false)]
#[Fillable([
    'id_dokter', 'hari_praktik', 'jam_mulai', 'jam_selesai', 'id_poliklinik',
    'status', 'deleted_at', 'index_hari', 'kuota_online', 'libur',
])]
final class DoctorSchedule extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/jadwal_dokter/';

    /** @var array<int, string> */
    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected static function booted(): void
    {
        self::addGlobalScope('active_schedule', function (Builder $builder): void {
            $builder->where($builder->qualifyColumn('status'), ActiveFlag::Active);
        });
    }

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::None;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_dokter' => 'integer',
            'id_poliklinik' => 'integer',
            'index_hari' => 'integer',
            'kuota_online' => 'integer',
            'libur' => 'boolean',
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter');
    }

    /** @return BelongsTo<Polyclinic, $this> */
    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'id_poliklinik');
    }
}
