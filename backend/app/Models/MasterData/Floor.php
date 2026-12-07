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
 * @property int|null $id_gedung
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property-read Building|null $building
 */
#[Table('ref_lantai', timestamps: false)]
#[Fillable(['id_gedung', 'nama', 'deskripsi', 'status'])]
final class Floor extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/lantai/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_gedung' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Building, $this> */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'id_gedung');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    /** @param Builder<self> $query */
    public static function constrainOperationalActive(Builder $query): void
    {
        $query->where('status', ActiveFlag::Active)
            ->whereHas('building', static function (Builder $building): void {
                $building->where('status', ActiveFlag::Active);
            });
    }
}
