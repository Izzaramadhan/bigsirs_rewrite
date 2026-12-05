<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Support\Editor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $id_ref_paket_tindakan
 * @property int|null $id_ref_tarif_tindakan
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property-read ProcedurePackage|null $package
 * @property-read MedicalProcedure|null $procedure
 */
#[Table('map_paket_tindakan', timestamps: false)]
#[Fillable(['id_ref_paket_tindakan', 'id_ref_tarif_tindakan', 'status'])]
final class ProcedurePackageItem extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, mixed> */
    public function editorColumns(): array
    {
        $editorId = Editor::id();

        return [
            'id_user' => $editorId <= 32767 ? $editorId : null,
            'updated_at' => $this->freshTimestampString(),
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_ref_paket_tindakan' => 'integer',
            'id_ref_tarif_tindakan' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProcedurePackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(ProcedurePackage::class, 'id_ref_paket_tindakan');
    }

    /** @return BelongsTo<MedicalProcedure, $this> */
    public function procedure(): BelongsTo
    {
        return $this->belongsTo(MedicalProcedure::class, 'id_ref_tarif_tindakan');
    }
}
