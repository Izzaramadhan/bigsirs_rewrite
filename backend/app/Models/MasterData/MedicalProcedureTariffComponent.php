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
 * @property int|null $id_tarif_tindakan
 * @property int|null $id_map_jenis_tarif_komponen
 * @property int|null $harga
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property-read MedicalProcedure|null $procedure
 * @property-read TariffTypeComponent|null $tariffTypeComponent
 */
#[Table('map_tarif_tindakan_komponen', timestamps: false)]
#[Fillable(['id_tarif_tindakan', 'id_map_jenis_tarif_komponen', 'harga', 'status'])]
final class MedicalProcedureTariffComponent extends Model implements MarksDeletedRows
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
            'id_tarif_tindakan' => 'integer',
            'id_map_jenis_tarif_komponen' => 'integer',
            'harga' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MedicalProcedure, $this> */
    public function procedure(): BelongsTo
    {
        return $this->belongsTo(MedicalProcedure::class, 'id_tarif_tindakan');
    }

    /** @return BelongsTo<TariffTypeComponent, $this> */
    public function tariffTypeComponent(): BelongsTo
    {
        return $this->belongsTo(TariffTypeComponent::class, 'id_map_jenis_tarif_komponen');
    }
}
