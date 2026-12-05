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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $id_jenis_tarif
 * @property float|null $persen
 * @property int|null $id_komponen
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property-read TariffType|null $tariffType
 * @property-read TariffComponent|null $component
 */
#[Table('map_jenis_tarif_komponen', timestamps: false)]
#[Fillable(['id_jenis_tarif', 'persen', 'id_komponen', 'status'])]
final class TariffTypeComponent extends Model implements MarksDeletedRows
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
            'id_jenis_tarif' => 'integer',
            'persen' => 'float',
            'id_komponen' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TariffType, $this> */
    public function tariffType(): BelongsTo
    {
        return $this->belongsTo(TariffType::class, 'id_jenis_tarif');
    }

    /** @return BelongsTo<TariffComponent, $this> */
    public function component(): BelongsTo
    {
        return $this->belongsTo(TariffComponent::class, 'id_komponen');
    }
}
