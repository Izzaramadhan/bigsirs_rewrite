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
 * @property int $id_ref_tindakan
 * @property int $id_aktor
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int $id_user
 * @property int $status
 * @property-read MedicalProcedure|null $procedure
 * @property-read Employee|null $employee
 */
#[Table('map_ref_tindakan_user', timestamps: false)]
#[Fillable(['id_ref_tindakan', 'id_aktor', 'status'])]
final class ProcedureUserMapping extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/tindakan_user/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_ref_tindakan' => 'integer',
            'id_aktor' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MedicalProcedure, $this> */
    public function procedure(): BelongsTo
    {
        return $this->belongsTo(MedicalProcedure::class, 'id_ref_tindakan');
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_aktor');
    }
}
