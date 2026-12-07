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
 * @property int|null $id_lantai
 * @property string|null $kode
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property-read Floor|null $floor
 */
#[Table('ref_bangsal', timestamps: false)]
#[Fillable(['id_lantai', 'kode', 'nama', 'deskripsi', 'status'])]
final class Ward extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/bangsal/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_lantai' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Floor, $this> */
    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class, 'id_lantai');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    /** @param Builder<self> $query */
    public static function constrainOperationalActive(Builder $query): void
    {
        $query->where('status', ActiveFlag::Active)
            ->whereHas('floor', static function (Builder $floor): void {
                Floor::constrainOperationalActive($floor);
            });
    }
}
