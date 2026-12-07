<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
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
 * @property int $id
 * @property string|null $kode
 * @property int|null $id_bangsal
 * @property int|null $id_kelas
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property int|null $status_update_aplicares
 * @property int|null $total_bed
 * @property int|null $total_bed_terpakai
 * @property int|null $total_bed_kosong
 * @property int|null $status_update_sirs
 * @property-read Ward|null $ward
 * @property-read RoomClass|null $roomClass
 */
#[Table('ref_kamar', timestamps: false)]
#[Fillable(['id_bangsal', 'id_kelas', 'kode', 'nama', 'deskripsi', 'status'])]
final class Room extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/kamar/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_bangsal' => 'integer',
            'id_kelas' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'status_update_aplicares' => 'integer',
            'total_bed' => 'integer',
            'total_bed_terpakai' => 'integer',
            'total_bed_kosong' => 'integer',
            'status_update_sirs' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ward, $this> */
    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class, 'id_bangsal');
    }

    /** @return BelongsTo<RoomClass, $this> */
    public function roomClass(): BelongsTo
    {
        return $this->belongsTo(RoomClass::class, 'id_kelas');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    /** @param Builder<self> $query */
    public static function constrainOperationalActive(Builder $query): void
    {
        $query->where('status', ActiveFlag::Active)
            ->whereHas('ward', static function (Builder $ward): void {
                Ward::constrainOperationalActive($ward);
            });
    }
}
