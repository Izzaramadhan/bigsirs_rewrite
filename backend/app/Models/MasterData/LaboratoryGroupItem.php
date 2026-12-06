<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property int|null $id_grup
 * @property int|null $id_item
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property-read LaboratoryItem|null $item
 */
#[Table('map_grup_item_lab', timestamps: false)]
#[Fillable(['id_grup', 'id_item', 'status'])]
final class LaboratoryGroupItem extends Pivot implements MarksDeletedRows
{
    use HasDeletedMarker;

    public $incrementing = true;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, mixed> */
    public function editorColumns(): array
    {
        return [];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_grup' => 'integer',
            'id_item' => 'integer',
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LaboratoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LaboratoryItem::class, 'id_item');
    }
}
