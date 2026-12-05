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
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property int|null $id_kelompok_laporan
 * @property int|null $id_ref_tarif_tindakan
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 */
#[Table('map_tindakan_kelompok_laporan', timestamps: false)]
#[Fillable(['id_kelompok_laporan', 'id_ref_tarif_tindakan', 'status'])]
final class MedicalProcedureReportGroup extends Pivot implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public $incrementing = true;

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
            'id_kelompok_laporan' => 'integer',
            'id_ref_tarif_tindakan' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
