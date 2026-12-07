<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $id_kamar
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property string|null $tersedia
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int|null $id_user
 * @property-read Room|null $room
 */
#[Table('ref_bed', timestamps: false)]
#[Fillable(['id_kamar', 'nama', 'deskripsi', 'status'])]
final class Bed extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/bed/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_kamar' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'id_kamar');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }
}
