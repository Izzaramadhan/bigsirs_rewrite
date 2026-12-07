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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property int|null $id_grup_rad
 * @property int|null $id_kelompok_rad
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property string $deleted_at
 * @property int $id_user
 * @property-read RadiologyItemGroup|null $itemGroup
 */
#[Table('map_grup_kelompok_rad', timestamps: false)]
#[Fillable(['id_grup_rad', 'id_kelompok_rad', 'status'])]
final class RadiologyGroupItemGroup extends Pivot implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public $incrementing = true;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_grup_rad' => 'integer',
            'id_kelompok_rad' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RadiologyItemGroup, $this> */
    public function itemGroup(): BelongsTo
    {
        return $this->belongsTo(RadiologyItemGroup::class, 'id_kelompok_rad');
    }
}
