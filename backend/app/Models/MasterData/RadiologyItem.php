<?php

namespace App\Models\MasterData;

use App\Enums\DeletedMarker;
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
 * @property int|null $id_kelompok_item_rad
 * @property string|null $nama
 * @property int $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property string $deleted_at
 * @property int $id_user
 * @property-read RadiologyItemGroup|null $group
 */
#[Table('ref_item_rad', timestamps: false)]
#[Fillable(['id_kelompok_item_rad', 'nama', 'status'])]
final class RadiologyItem extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/item_rad/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_kelompok_item_rad' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RadiologyItemGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(RadiologyItemGroup::class, 'id_kelompok_item_rad')->withDefault();
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }
}
